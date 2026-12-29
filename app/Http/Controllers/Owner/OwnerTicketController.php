<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TicketAttachment;
use App\Models\TicketMessage;
use App\Models\User;
use App\Notifications\TicketReplyNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class OwnerTicketController extends Controller
{
    public function index(Request $request)
    {
        $query = SupportTicket::with(['tenant', 'user', 'latestMessage'])->latest('updated_at');

        // Stats calculation
        $stats = [
            'total' => SupportTicket::count(),
            'open' => SupportTicket::whereIn('status', ['open', 'in_progress'])->count(),
            'awaiting_reply' => SupportTicket::whereIn('status', ['open', 'in_progress'])
                ->where('last_reply_by', 'tenant')
                ->count(),
            'urgent' => SupportTicket::where('priority', 'urgent')
                ->whereIn('status', ['open', 'in_progress', 'answered'])
                ->count(),
            'resolved' => SupportTicket::whereIn('status', ['resolved', 'closed'])->count(),
            'departments' => SupportTicket::query()->whereNotNull('department')->distinct('department')->count('department'),
        ];

        // Search Filter
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%")
                  ->orWhereHas('tenant', function ($t) use ($search) {
                      $t->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('domain', 'like', "%{$search}%");
                  });
            });
        }

        // Status Filter
        if ($status = $request->input('status')) {
            if ($status === 'open') {
                $query->whereIn('status', ['open', 'in_progress', 'answered']);
            } elseif ($status === 'pending_reply') {
                $query->whereIn('status', ['open', 'in_progress'])->where('last_reply_by', 'tenant');
            } else {
                $query->where('status', $status);
            }
        }

        // Priority Filter
        if ($priority = $request->input('priority')) {
            $query->where('priority', $priority);
        }

        // Department Filter
        if ($dept = $request->input('department')) {
            $query->where('department', $dept);
        }

        // Tenant Filter
        if ($tenantId = $request->input('tenant_id')) {
            $query->where('tenant_id', $tenantId);
        }

        $allowedPerPage = [15, 20, 30, 50, 100, 250, 500];
        $requestedPerPage = (int) $request->input('per_page', 15);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 15;
        $tickets = $query->paginate($perPage)->withQueryString();
        $tenants = Tenant::orderBy('company_name')->select('id', 'company_name', 'domain')->get();
        $departments = SupportTicket::query()->whereNotNull('department')->distinct()->orderBy('department')->pluck('department');

        return view('owner.tickets.index', compact('tickets', 'stats', 'tenants', 'departments'));
    }

    public function show(SupportTicket $ticket)
    {
        $ticket->load([
            'tenant.plan',
            'tenant.activeSubscription',
            'tenant.users',
            'user',
            'messages.user',
            'messages.attachments'
        ]);

        return view('owner.tickets.show', compact('ticket'));
    }

    public function reply(Request $request, SupportTicket $ticket)
    {
        $request->validate([
            'message' => 'required|string|max:10000',
            'is_internal_note' => 'nullable|boolean',
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => 'file|max:10240|mimes:jpg,jpeg,png,gif,webp,pdf,txt,csv,log,zip',
        ]);

        $isInternal = $request->boolean('is_internal_note');

        $storedPaths = [];
        $tenantUsers = collect();

        DB::beginTransaction();
        try {
            $message = TicketMessage::create([
                'support_ticket_id' => $ticket->id,
                'user_id' => auth()->id(),
                'sender_type' => 'owner',
                'message' => $request->message,
                'is_internal_note' => $isInternal,
            ]);

            // Handle Attachments
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store("private-ticket-attachments/{$ticket->id}", 'local');
                    $storedPaths[] = $path;
                    TicketAttachment::create([
                        'ticket_message_id' => $message->id,
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'file_type' => $file->getClientOriginalExtension(),
                        'file_size' => $file->getSize(),
                    ]);
                }
            }

            // Update ticket status & timestamps if it's a public reply
            if (!$isInternal) {
                $ticket->update([
                    'status' => 'answered',
                    'last_reply_by' => 'owner',
                    'last_reply_at' => now(),
                ]);

                // Notify Tenant ISP Admins
                $tenantUsers = User::where('tenant_id', $ticket->tenant_id)
                    ->whereIn('role', ['isp_admin', 'admin', 'tenant_owner'])
                    ->get();

            }

            app(\App\Services\Audit\TenantAuditService::class)->log(
                $ticket->tenant_id,
                $isInternal ? 'owner_ticket_internal_note_added' : 'owner_ticket_reply_sent',
                $isInternal ? 'Owner added an internal ticket note.' : 'Owner sent a ticket reply.',
                ['ticket_id' => $ticket->id, 'message_id' => $message->id, 'attachment_count' => count($storedPaths)]
            );

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }
            Log::error('Owner ticket reply failed', ['ticket_id' => $ticket->id, 'user_id' => auth()->id(), 'exception' => $e]);
            return back()->with('error', 'Failed to submit response. Please try again.');
        }
        if (!$isInternal && $tenantUsers->isNotEmpty()) {
            try {
                Notification::send($tenantUsers, new TicketReplyNotification($ticket, $message, 'tenant'));
            } catch (\Throwable $notificationException) {
                Log::warning('Owner ticket reply notification failed after commit', [
                    'ticket_id' => $ticket->id,
                    'message_id' => $message->id,
                    'exception' => $notificationException,
                ]);
            }
        }

        $msgText = $isInternal ? 'Internal note added successfully.' : 'Reply sent to tenant successfully.';
        return back()->with('success', $msgText);
    }

    public function updateStatus(Request $request, SupportTicket $ticket)
    {
        $request->validate([
            'status' => 'required|in:open,in_progress,answered,resolved,closed',
        ]);

        $data = ['status' => $request->status];
        if ($request->status === 'resolved') {
            $data['resolved_at'] = now();
        } elseif ($request->status === 'closed') {
            $data['closed_at'] = now();
        }

        DB::transaction(function () use ($ticket, $data, $request): void {
            $ticket = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            $previousStatus = $ticket->status;
            $ticket->update($data + ['last_reply_at' => now()]);
            app(\App\Services\Audit\TenantAuditService::class)->log(
                $ticket->tenant_id,
                'owner_ticket_status_changed',
                'Owner changed support ticket status.',
                ['ticket_id' => $ticket->id, 'from' => $previousStatus, 'to' => $request->status]
            );
        });

        return back()->with('success', "Ticket status updated to " . ucfirst(str_replace('_', ' ', $request->status)));
    }

    public function updatePriority(Request $request, SupportTicket $ticket)
    {
        $validated = $request->validate([
            'priority' => 'required|in:low,medium,high,urgent',
        ]);

        DB::transaction(function () use ($ticket, $validated): void {
            $ticket = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            $previousPriority = $ticket->priority;
            $ticket->update(['priority' => $validated['priority']]);
            app(\App\Services\Audit\TenantAuditService::class)->log(
                $ticket->tenant_id,
                'owner_ticket_priority_changed',
                'Owner changed support ticket priority.',
                ['ticket_id' => $ticket->id, 'from' => $previousPriority, 'to' => $validated['priority']]
            );
        });

        return back()->with('success', "Priority updated to " . ucfirst($request->priority));
    }

    public function destroy(SupportTicket $ticket)
    {
        $ticketId = $ticket->id;
        $ticketNumber = $ticket->ticket_number;

        app(\App\Services\Audit\TenantAuditService::class)->log(
            $ticket->tenant_id,
            'owner_ticket_deleted',
            'Owner deleted a support ticket.',
            ['ticket_id' => $ticketId, 'ticket_number' => $ticketNumber]
        );

        $ticket->delete();

        try {
            Storage::disk('local')->deleteDirectory("private-ticket-attachments/{$ticketId}");
        } catch (\Throwable $e) {
            Log::warning('Failed to clean up deleted ticket attachment directory.', [
                'ticket_id' => $ticketId,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()->route('owner.tickets.index')->with('success', "Ticket #{$ticketNumber} deleted successfully.");
    }

    public function downloadAttachment(SupportTicket $ticket, TicketAttachment $attachment)
    {
        abort_unless($attachment->message()->where('support_ticket_id', $ticket->id)->exists(), 404);

        return $attachment->download();
    }
}
