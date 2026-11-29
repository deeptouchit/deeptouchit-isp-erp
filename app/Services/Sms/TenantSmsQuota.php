<?php

namespace App\Services\Sms;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class TenantSmsQuota
{
    public function snapshot(Tenant $tenant): array
    {
        $subscription = $tenant->activeSubscription;
        $start = $subscription?->current_period_start?->toDateString();
        $end = $subscription?->current_period_end?->toDateString();
        $today = now()->toDateString();
        if ($start && $start > $today) {
            $start = $subscription->previous_sms_cycle_start;
            $end = $subscription->previous_sms_cycle_end;
        }
        $current = $start && $end && $start <= $today && $today <= $end
            && in_array($subscription->status, ['active', 'trial'], true);
        $limit = (int) ($tenant->plan?->sms_parts_per_cycle ?? 0);
        $usage = $start ? (int) DB::table('tenant_sms_cycle_usage')
            ->where('tenant_id', $tenant->id)->where('cycle_start', $start)->value('parts_used') : 0;

        return [
            'enabled' => (bool) $tenant->platform_sms_enabled,
            'current' => (bool) $current,
            'start' => $start,
            'end' => $end,
            'limit' => $limit,
            'used' => $usage,
            'remaining' => $current ? max(0, $limit - $usage) : 0,
        ];
    }

    public function reserve(int $tenantId, int $parts): ?string
    {
        if ($parts < 1) {
            return null;
        }

        return DB::transaction(function () use ($tenantId, $parts): ?string {
            $tenant = Tenant::query()->lockForUpdate()->find($tenantId);
            if (!$tenant || !$tenant->platform_sms_enabled || $tenant->status !== 'active') {
                return null;
            }
            $quota = $this->snapshot($tenant);
            if (!$quota['current'] || $parts > $quota['remaining']) {
                return null;
            }

            DB::table('tenant_sms_cycle_usage')->updateOrInsert(
                ['tenant_id' => $tenantId, 'cycle_start' => $quota['start']],
                ['parts_used' => $quota['used'] + $parts]
            );

            return $quota['start'];
        });
    }

    public function release(int $tenantId, string $cycleStart, int $parts): void
    {
        if ($parts < 1) {
            return;
        }

        DB::transaction(function () use ($tenantId, $cycleStart, $parts): void {
            Tenant::query()->lockForUpdate()->find($tenantId);
            DB::table('tenant_sms_cycle_usage')->where('tenant_id', $tenantId)
                ->where('cycle_start', $cycleStart)->where('parts_used', '>=', $parts)
                ->decrement('parts_used', $parts);
        });
    }
}
