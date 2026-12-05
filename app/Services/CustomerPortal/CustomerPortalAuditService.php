<?php

namespace App\Services\CustomerPortal;

use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Models\TenantCustomerAccount;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class CustomerPortalAuditService
{
    private const EVENTS = [
        'CUSTOMER_PORTAL_LOGIN_SUCCEEDED',
        'CUSTOMER_PORTAL_LOGIN_FAILED',
        'CUSTOMER_PORTAL_LOGOUT',
        'CUSTOMER_PORTAL_PASSWORD_CHANGED',
        'CUSTOMER_PORTAL_ACTIVATED',
        'CUSTOMER_PORTAL_INVITATION_SENT',
        'CUSTOMER_PORTAL_RECOVERY_REQUESTED',
        'CUSTOMER_PORTAL_RECOVERY_DELIVERY_FAILED',
        'CUSTOMER_PORTAL_PASSWORD_RESET',
        'CUSTOMER_PORTAL_STAFF_LOGIN',
    ];

    public function record(Tenant $tenant, string $event, ?TenantCustomerAccount $account = null, bool $staff = false): void
    {
        if (!in_array($event, self::EVENTS, true) || ($account && (int) $account->tenant_id !== (int) $tenant->id)) {
            throw new InvalidArgumentException('Invalid customer portal audit event or tenant.');
        }
        $actor = $staff ? Auth::guard('web')->user() : null;
        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => $staff ? 'staff' : ($account ? 'customer' : 'system'),
            'actor_id' => $staff ? $actor?->id : $account?->id,
            'actor_name' => $staff ? 'Staff' : ($account ? 'Customer' : 'System'),
            'event_type' => $event,
            'description' => 'Customer portal authentication event.',
            'metadata' => $account ? ['customer_id' => $account->customer_id, 'account_id' => $account->id] : [],
        ]);
    }
}
