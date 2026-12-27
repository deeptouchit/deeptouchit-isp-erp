<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\NotificationScopeService;
use Illuminate\Http\Request;

class OwnerNotificationController extends Controller
{
    /**
     * Get unread notifications for owner header dropdown (JSON API).
     * Strictly scoped to ISP Admin -> Owner tickets only.
     */
    public function unreadList(NotificationScopeService $scope)
    {
        $user = auth()->user();

        $notifications = $scope->ownerUnreadNotifications($user, 10)
            ->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'type' => $notification->data['type'] ?? 'general',
                    'title' => $notification->data['subject'] ?? 'Notification',
                    'message' => $notification->data['message'] ?? '',
                    'link' => $notification->data['link'] ?? '#',
                    'priority' => $notification->data['priority'] ?? 'normal',
                    'time_ago' => $notification->created_at->diffForHumans(),
                ];
            })
            ->values();

        $unreadCount = $scope->ownerUnreadCount($user);

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    /**
     * Mark a single owner notification as read
     */
    public function markAsRead(?Request $request = null, $id = null)
    {
        $request = $request ?? request();
        $id = $id ?? $request->route('id');
        $notification = app(NotificationScopeService::class)
            ->ownerUnreadNotifications(auth()->user(), 500)
            ->firstWhere('id', $id);
        if ($notification) {
            $notification->markAsRead();
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back();
    }

    /**
     * Mark all owner notifications as read
     */
    public function markAllAsRead(?Request $request = null)
    {
        $request = $request ?? request();
        app(NotificationScopeService::class)->markOwnerNotificationsAsRead(auth()->user());

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }
}
