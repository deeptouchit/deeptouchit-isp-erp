<?php

namespace App\Http\Controllers\CustomerPortal;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantCustomerAccount;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class CustomerPortalNotificationController extends Controller
{
    private function authorizeCustomer(Tenant $tenant): TenantCustomerAccount
    {
        $user = Auth::guard('customer')->user();
        abort_unless($user instanceof TenantCustomerAccount, 401);
        abort_if((int) $user->tenant_id !== (int) $tenant->id, 403);

        return $user;
    }

    private function hasNotificationsTable(): bool
    {
        static $exists = null;

        return $exists ??= Schema::hasTable('notifications');
    }

    public function index(Tenant $tenant)
    {
        $user = $this->authorizeCustomer($tenant);

        $notifications = $this->hasNotificationsTable()
            ? $user->notifications()->latest()->paginate(15)
            : new LengthAwarePaginator([], 0, 15);

        return view('customer-portal.notifications.index', compact('tenant', 'notifications'));
    }

    public function read(Request $request, Tenant $tenant, string $id)
    {
        $user = $this->authorizeCustomer($tenant);

        if (! $this->hasNotificationsTable()) {
            return $request->expectsJson()
                ? response()->json(['success' => true])
                : back()->with('info', __('Notifications are currently unavailable.'));
        }

        $notification = $user->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return $request->expectsJson() ? response()->json(['success' => true]) : back();
    }

    public function readAll(Request $request, Tenant $tenant)
    {
        $user = $this->authorizeCustomer($tenant);

        if ($this->hasNotificationsTable()) {
            $user->unreadNotifications()->update(['read_at' => now()]);
        }

        return $request->expectsJson()
            ? response()->json(['success' => true])
            : back()->with('success', __('All notifications marked as read.'));
    }
}
