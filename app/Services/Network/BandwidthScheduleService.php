<?php

namespace App\Services\Network;

use App\Models\TenantCustomer;
use App\Models\TenantCustomerBandwidthSchedule;
use App\Models\TenantInternetPackage;
use App\Models\TenantIpPool;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Applies production-grade Peak / Off-Peak bandwidth schedules via FreeRADIUS
 * Framed-Pool override (radreply) + RADIUS PoD disconnect (UDP 3799).
 *
 * This preserves static BDIX/GGC/FNA/CDN queues on MikroTik routers that shape
 * IIG traffic by IP pool subnet and avoids stale per-/32 simple queues.
 */
class BandwidthScheduleService
{
    public function __construct(protected RadiusService $radiusService) {}

    /**
     * Resolve the MikroTik IP pool name associated with a package.
     */
    public function resolvePoolName(?TenantInternetPackage $package): ?string
    {
        if (!$package) {
            return null;
        }

        if (!empty($package->ip_pool_id)) {
            $pool = TenantIpPool::where('tenant_id', $package->tenant_id)
                ->whereKey($package->ip_pool_id)
                ->value('name');
            if (!empty($pool)) {
                return (string) $pool;
            }
        }

        $profile = trim((string) ($package->mikrotik_profile ?? ''));
        if ($profile !== '') {
            $matchingPool = TenantIpPool::where('tenant_id', $package->tenant_id)
                ->where('name', $profile)
                ->value('name');
            if (!empty($matchingPool)) {
                return (string) $matchingPool;
            }

            return $profile;
        }

        return null;
    }

    /**
     * Determine whether a customer is eligible for active bandwidth scheduling.
     * Expired, due, suspended, disabled, or disconnected subscribers are NEVER overridden.
     */
    public function isCustomerEligible(?TenantCustomer $customer): bool
    {
        if (!$customer) {
            return false;
        }

        $status = strtolower((string) ($customer->status ?? ''));
        if ($status !== 'active') {
            return false;
        }

        if ($customer->expiry_date && Carbon::parse($customer->expiry_date)->endOfDay()->isPast()) {
            return false;
        }

        return !empty(trim((string) $customer->username));
    }

    /**
     * Switch the subscriber's FreeRADIUS group (radusergroup) and clean any stale
     * radreply Framed-Pool entry so radgroupreply's `:=` operator never overrides
     * the scheduled pool during authorization.
     */
    public function setScheduledPackageGroup(int $tenantId, string $username, TenantInternetPackage $targetPackage): void
    {
        $username = trim($username);
        if ($username === '') {
            return;
        }

        $this->radiusService->syncPackageGroup($targetPackage);
        $groupName = RadiusService::getGroupName($targetPackage);

        DB::transaction(function () use ($tenantId, $username, $groupName): void {
            DB::table('radreply')
                ->where('tenant_id', $tenantId)
                ->where('username', $username)
                ->where('attribute', 'Framed-Pool')
                ->delete();

            DB::table('radusergroup')
                ->where('tenant_id', $tenantId)
                ->where('username', $username)
                ->delete();

            DB::table('radusergroup')->insert([
                'tenant_id' => $tenantId,
                'username' => $username,
                'groupname' => $groupName,
                'priority' => 1,
            ]);
        });
    }

    /**
     * Clear any scheduled override and restore the subscriber to their base package group.
     */
    public function setFramedPoolReply(int $tenantId, string $username, ?string $poolName): void
    {
        $username = trim($username);
        if ($username === '') {
            return;
        }

        DB::table('radreply')
            ->where('tenant_id', $tenantId)
            ->where('username', $username)
            ->where('attribute', 'Framed-Pool')
            ->delete();
    }

    /**
     * Apply a single schedule. When $force is false, only switches when target mode/pool differs.
     *
     * @return array{success: bool, changed: bool, mode: ?string, pool: ?string, message: string}
     */
    public function applySchedule(
        TenantCustomerBandwidthSchedule $schedule,
        bool $force = false,
        ?Carbon $now = null
    ): array {
        $schedule->loadMissing(['customer.router', 'customer.package', 'peakPackage', 'offPeakPackage']);
        $customer = $schedule->customer;

        if (!$schedule->is_active) {
            return [
                'success' => true,
                'changed' => false,
                'mode' => null,
                'pool' => null,
                'message' => __('Schedule is inactive.'),
            ];
        }

        if (!$this->isCustomerEligible($customer)) {
            if ($customer && !empty($customer->username)) {
                $this->setFramedPoolReply((int) $schedule->tenant_id, (string) $customer->username, null);
            }

            return [
                'success' => true,
                'changed' => false,
                'mode' => null,
                'pool' => null,
                'message' => __('Skipped: subscriber is not active or has expired.'),
            ];
        }

        $targetMode = $schedule->resolveTargetMode($now);
        $targetPackage = $schedule->packageForMode($targetMode);
        $targetPool = $this->resolvePoolName($targetPackage);

        if (!$targetPool) {
            $err = __('Target package has no configured IP pool.');
            $schedule->update(['last_error' => $err]);
            return [
                'success' => false,
                'changed' => false,
                'mode' => $targetMode,
                'pool' => null,
                'message' => $err,
            ];
        }

        if (!$force && $schedule->current_mode === $targetMode && $schedule->applied_pool === $targetPool) {
            return [
                'success' => true,
                'changed' => false,
                'mode' => $targetMode,
                'pool' => $targetPool,
                'message' => __('Already on target mode.'),
            ];
        }

        try {
            $this->setScheduledPackageGroup((int) $schedule->tenant_id, (string) $customer->username, $targetPackage);
            $disconnectResult = $this->radiusService->disconnectSubscriberWithFallback($customer);

            $schedule->update([
                'current_mode' => $targetMode,
                'applied_pool' => $targetPool,
                'last_applied_at' => now(),
                'last_error' => empty($disconnectResult['success']) ? ($disconnectResult['message'] ?? null) : null,
            ]);

            return [
                'success' => true,
                'changed' => true,
                'mode' => $targetMode,
                'pool' => $targetPool,
                'message' => __('Applied :mode pool (:pool).', [
                    'mode' => $targetMode === 'peak' ? __('Peak') : __('Off-Peak'),
                    'pool' => $targetPool,
                ]),
            ];
        } catch (\Throwable $e) {
            Log::warning('Bandwidth schedule apply failed', [
                'schedule_id' => $schedule->id,
                'customer_id' => $schedule->customer_id,
                'error' => $e->getMessage(),
            ]);

            $schedule->update(['last_error' => $e->getMessage()]);

            return [
                'success' => false,
                'changed' => false,
                'mode' => $targetMode,
                'pool' => $targetPool,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Remove any Framed-Pool override and return the subscriber to their base package pool.
     */
    public function clearScheduleOverride(TenantCustomerBandwidthSchedule $schedule, bool $disconnect = true): void
    {
        $schedule->loadMissing(['customer.router', 'customer.package']);
        $customer = $schedule->customer;

        if ($customer && !empty($customer->username)) {
            $this->setFramedPoolReply((int) $schedule->tenant_id, (string) $customer->username, null);
            if ($customer->package && $this->isCustomerEligible($customer)) {
                $this->setScheduledPackageGroup((int) $schedule->tenant_id, (string) $customer->username, $customer->package);
            }
            if ($disconnect && $this->isCustomerEligible($customer)) {
                $this->radiusService->disconnectSubscriberWithFallback($customer);
            }
        }

        $schedule->update([
            'current_mode' => null,
            'applied_pool' => null,
        ]);
    }
}
