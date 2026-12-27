<?php

namespace App\Services;

use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\NewTicketOwnerNotification;
use App\Notifications\TicketReplyNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

class NotificationScopeService
{
    public const OWNER_NOTIFICATION_CLASSES = [
        NewTicketOwnerNotification::class,
        TicketReplyNotification::class,
    ];

    public const TENANT_TYPES = [
        'bangla_qr_pending',
        'reseller_recharge_pending',
        'reseller_recharge_status',
        'ticket_reply',
        'ticket_activity',
        'ticket_reply_owner',
        'ticket_created',
        'ticket_updated',
        'ticket_status',
        'support_escalation',
        'field_job',
        'installation',
    ];

    public function canReceive(User $user, string $type): bool
    {
        if ($user->isOwner() || $user->isIspAdmin()) {
            return true;
        }

        if ($user->isResellerUser()) {
            return in_array($type, [
                'ticket_reply',
                'ticket_activity',
                'reseller_recharge_status',
                'reseller_recharge_pending',
                'field_job',
                'installation',
            ], true);
        }

        if ($user->isTechnician()) {
            return in_array($type, [
                'ticket_reply',
                'ticket_activity',
                'ticket_status',
                'support_escalation',
                'field_job',
                'installation',
            ], true) && (
                $user->hasPermission('support.tickets')
                || $user->hasPermission('support.field_jobs')
                || $user->hasPermission('support.installations')
                || $user->hasPermission('support.escalations')
            );
        }

        if ($user->isCollector()) {
            return in_array($type, [
                'ticket_reply',
                'ticket_activity',
                'ticket_status',
            ], true) && $user->hasPermission('support.tickets');
        }

        return match ($type) {
            'bangla_qr_pending' =>
                $user->hasPermission('billing.gateways')
                || $user->hasPermission('billing.collect'),
            'reseller_recharge_pending', 'reseller_recharge_status' =>
                $user->hasPermission('resellers.wallet')
                || $user->hasPermission('billing.wholesale'),
            'ticket_reply', 'ticket_activity', 'ticket_reply_owner',
            'ticket_created', 'ticket_updated', 'ticket_status',
            'support_escalation', 'field_job', 'installation' =>
                $user->hasPermission('support.tickets')
                || $user->hasPermission('support.field_jobs')
                || $user->hasPermission('support.installations')
                || $user->hasPermission('support.escalations'),
            default => true,
        };
    }

    public function filterRecipients(Collection $users, string $type): Collection
    {
        return $users->filter(fn (User $user) => $this->canReceive($user, $type))->values();
    }

    /**
     * Return unread notifications strictly intended for the Owner panel:
     * only ISP Admin -> Owner tickets (excluding customer & reseller tickets).
     */
    public function ownerUnreadNotifications(?User $user, int $limit = 10): Collection
    {
        if (! $user) {
            return collect();
        }

        $candidates = $user->unreadNotifications()
            ->whereIn('type', self::OWNER_NOTIFICATION_CLASSES)
            ->latest()
            ->get();

        $allowed = $this->filterOwnerPanelNotifications($candidates);

        return $limit > 0 ? $allowed->take($limit)->values() : $allowed->values();
    }

    public function ownerUnreadCount(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        $candidates = $user->unreadNotifications()
            ->whereIn('type', self::OWNER_NOTIFICATION_CLASSES)
            ->get(['id', 'type', 'data']);

        return $this->filterOwnerPanelNotifications($candidates)->count();
    }

    public function markOwnerNotificationsAsRead(?User $user): void
    {
        if (! $user) {
            return;
        }

        $ids = $this->ownerUnreadNotifications($user, 0)->pluck('id');
        if ($ids->isNotEmpty()) {
            $user->unreadNotifications()->whereIn('id', $ids)->update(['read_at' => now()]);
        }
    }

    private function filterOwnerPanelNotifications(Collection $notifications): Collection
    {
        if ($notifications->isEmpty()) {
            return collect();
        }

        $ticketIds = $notifications
            ->map(fn (DatabaseNotification $n) => (int) ($n->data['ticket_id'] ?? 0))
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        $nonOwnerTicketIds = $ticketIds->isNotEmpty()
            ? SupportTicket::query()
                ->whereIn('id', $ticketIds)
                ->where(function ($q): void {
                    $q->whereNotNull('customer_id')
                        ->orWhereNotNull('reseller_id');
                })
                ->pluck('id')
                ->flip()
            : collect();

        return $notifications->filter(function (DatabaseNotification $n) use ($nonOwnerTicketIds): bool {
            $data = is_array($n->data) ? $n->data : [];
            $ticketId = (int) ($data['ticket_id'] ?? 0);

            if ($ticketId > 0 && $nonOwnerTicketIds->has($ticketId)) {
                return false;
            }

            if ($n->type === NewTicketOwnerNotification::class) {
                return true;
            }

            if ($n->type === TicketReplyNotification::class) {
                $recipientType = $data['recipient_type'] ?? null;
                if ($recipientType !== null) {
                    return $recipientType === 'owner';
                }

                $link = (string) ($data['link'] ?? '');

                return str_contains($link, '/owner/tickets/');
            }

            return false;
        })->values();
    }
}
