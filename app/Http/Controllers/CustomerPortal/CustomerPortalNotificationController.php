<?php
namespace App\Http\Controllers\CustomerPortal;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class CustomerPortalNotificationController extends Controller
{
    public function index(Tenant $tenant) { $notifications = Auth::guard('customer')->user()->notifications()->latest()->paginate(15); return view('customer-portal.notifications.index', compact('tenant', 'notifications')); }
    public function read(Request $request, Tenant $tenant, string $id) { $notification = Auth::guard('customer')->user()->notifications()->whereKey($id)->firstOrFail(); $notification->markAsRead(); return $request->expectsJson() ? response()->json(['success' => true]) : back(); }
    public function readAll(Tenant $tenant) { Auth::guard('customer')->user()->unreadNotifications()->update(['read_at' => now()]); return back()->with('success', __('All notifications marked as read.')); }
}
