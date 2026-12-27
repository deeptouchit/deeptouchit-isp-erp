<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Models\TenantReseller;
use App\Models\TicketAttachment;
use App\Models\TicketMessage;
use App\Models\User;
use App\Notifications\NewTicketOwnerNotification;
use App\Notifications\TicketActivityNotification;
use App\Notifications\TicketReplyNotification;
use App\Services\NotificationScopeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantTicketController extends Controller
{
    private const RESELLER_DEPARTMENTS = [
        'technical' => 'Technical / NOC', 'billing' => 'Billing & Wallet', 'network' => 'Network & Router',
        'package' => 'Package & Speed', 'general' => 'General Support', 'sms_gateway' => 'SMS Gateway',
        'payment_gateway' => 'Payment Gateway',
    ];

    private function isResellerPortal(): bool
    {
        return Auth::user()?->reseller_id !== null || request()->routeIs('reseller.*');
    }

    private function getResellerData(): array
    {
        $user = Auth::user();
        $reseller = $user?->reseller;
        abort_unless($reseller && $user?->tenant_id && (int) $reseller->tenant_id === (int) $user->tenant_id, 403);

        return [$user, $reseller, $reseller->tenant];
    }
    /**
     * Get Current Active Tenant Workspace
     */
    protected function getTenant(): Tenant
    {
        $user = auth()->user();
        $tenant = $user?->tenant;
        if (!$tenant && $user?->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        }
        $tenantId = session('tenant_id');
        if (!$tenant && $tenantId) {
            $tenant = Tenant::find($tenantId);
        }

        if (!$tenant) {
            abort(403, __('Tenant context not found. Please log in.'));
        }

        return $tenant;
    }

    /**
     * Display All Support Tickets List
     */
    public function index(Request $request): View
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalIndex($request);
        }

        $tenant = $this->getTenant();
        $tenantId = $tenant->id;
        $authUser = auth()->user();

        $department = $request->get('department', 'all');
        $priority = $request->get('priority', 'all');
        $status = $request->get('status', 'all');
        $search = trim($request->get('search', ''));
        $perPage = (int) $request->get('per_page', 20);

        // 1. Build Filtered Query
        $query = SupportTicket::where('tenant_id', $tenantId)->latest('updated_at');

        // Scope strictly to collector's own tickets
        if ($authUser && ($authUser->isCollector() || $authUser->isTechnician())) {
            $query->where('user_id', $authUser->id);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        if ($department !== 'all' && !empty($department)) {
            $query->where('department', $department);
        }

        if ($priority !== 'all' && !empty($priority)) {
            $query->where('priority', $priority);
        }

        if ($status !== 'all' && !empty($status)) {
            if ($status === 'open') {
                $query->whereIn('status', ['open', 'in_progress', 'answered']);
            } elseif ($status === 'closed') {
                $query->whereIn('status', ['resolved', 'closed']);
            } else {
                $query->where('status', $status);
            }
        }

        $tickets = $query->paginate($perPage)->withQueryString();

        // 2. Compute 6 KPI Summary Cards
        $baseKpiQuery = SupportTicket::where('tenant_id', $tenantId);
        if ($authUser && ($authUser->isCollector() || $authUser->isTechnician())) {
            $baseKpiQuery->where('user_id', $authUser->id);
        }

        $totalTickets = (clone $baseKpiQuery)->count();
        $openTickets = (clone $baseKpiQuery)->where('status', 'open')->count();
        $inProgressTickets = (clone $baseKpiQuery)->where('status', 'in_progress')->count();
        $answeredTickets = (clone $baseKpiQuery)->where('status', 'answered')->count();
        $urgentTickets = (clone $baseKpiQuery)->whereIn('priority', ['urgent', 'high'])->whereNotIn('status', ['resolved', 'closed'])->count();
        $closedTickets = (clone $baseKpiQuery)->whereIn('status', ['resolved', 'closed'])->count();

        $stats = [
            'total' => $totalTickets,
            'open' => $openTickets,
            'in_progress' => $inProgressTickets,
            'answered' => $answeredTickets,
            'urgent' => $urgentTickets,
            'closed' => $closedTickets,
        ];

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.tickets.index', compact(
            'tenant',
            'currencySymbol',
            'tickets',
            'stats',
            'department',
            'priority',
            'status',
            'search',
            'perPage'
        ));
    }

    /**
     * Show Create New Ticket Form
     */
    public function create(): View
    {
        $tenant = $this->getTenant();
        $currencySymbol = $tenant->currency_symbol ?? '৳';
        return view('tenant.tickets.create', compact('tenant', 'currencySymbol'));
    }

    /**
     * Store Newly Created Ticket
     */
    public function store(Request $request)
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalStore($request);
        }

        $tenant = $this->getTenant();
        $tenantId = $tenant->id;

        $request->validate([
            'subject' => 'required|string|max:255',
            'department' => 'required|string|in:general,technical,billing,sms_gateway,payment_gateway',
            'priority' => 'required|in:low,medium,high,urgent',
            'message' => 'required|string',
            'attachments.*' => 'nullable|file|max:10240', // 10MB max
        ], [
            'subject.required' => __('Please enter a ticket subject.'),
            'subject.max' => __('Subject may not be greater than 255 characters.'),
            'department.required' => __('Please select a department.'),
            'department.in' => __('Selected department is invalid.'),
            'priority.required' => __('Please select a priority level.'),
            'priority.in' => __('Selected priority is invalid.'),
            'message.required' => __('Please enter a detailed message.'),
            'attachments.*.file' => __('Each attachment must be a valid file.'),
            'attachments.*.max' => __('Each attachment may not be larger than 10MB.'),
        ]);

        DB::beginTransaction();
        try {
            // Generate unique ticket number e.g. TKT-26-10492
            $ticketNumber = 'TKT-' . date('y') . '-' . strtoupper(Str::random(5));
            while (SupportTicket::where('ticket_number', $ticketNumber)->exists()) {
                $ticketNumber = 'TKT-' . date('y') . '-' . strtoupper(Str::random(5));
            }

            $ticket = SupportTicket::create([
                'ticket_number' => $ticketNumber,
                'tenant_id' => $tenantId,
                'user_id' => auth()->id() ?? 1,
                'department' => $request->department,
                'priority' => $request->priority,
                'status' => 'open',
                'subject' => $request->subject,
                'last_reply_by' => 'tenant',
                'last_reply_at' => now(),
            ]);

            $message = TicketMessage::create([
                'support_ticket_id' => $ticket->id,
                'user_id' => auth()->id() ?? 1,
                'sender_type' => 'tenant',
                'message' => $request->message,
                'is_internal_note' => false,
            ]);

            // Handle Attachments
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store("tickets/{$ticket->id}", 'public');
                    TicketAttachment::create([
                        'ticket_message_id' => $message->id,
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'file_type' => $file->getClientOriginalExtension(),
                        'file_size' => $file->getSize(),
                    ]);
                }
            }

            // Dispatch notification to Owner / Super Admins
            $superAdmins = User::whereIn('role', ['owner', 'super_admin'])->get();
            if ($superAdmins->isNotEmpty()) {
                try {
                    Notification::send($superAdmins, new NewTicketOwnerNotification($ticket));
                } catch (\Throwable $e) {
                    // Ignore mailer transport issues
                }
            }

            DB::commit();

            return redirect()->route('tenant.tickets.show', $ticket->id)->with('success', __('Support ticket :number has been created successfully. Our team will review and reply shortly.', ['number' => $ticketNumber]));
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', __('Failed to create ticket: :error', ['error' => $e->getMessage()]));
        }
    }

    /**
     * Show Support Ticket Conversation
     */
    public function downloadAttachment(SupportTicket|int|string $ticket, int $attachment): StreamedResponse
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalDownloadAttachment((int) ($ticket instanceof SupportTicket ? $ticket->id : $ticket), $attachment);
        }

        if (!$ticket instanceof SupportTicket) {
            $ticket = SupportTicket::findOrFail($ticket);
        }

        $tenant = $this->getTenant();
        $user = auth()->user();
        abort_if($ticket->tenant_id != $tenant->id && !$user?->isOwner(), 403);
        abort_if($user && ($user->isCollector() || $user->isTechnician()) && $ticket->user_id !== $user->id, 403);

        $file = TicketAttachment::whereHas('message', fn ($query) => $query
            ->where('support_ticket_id', $ticket->id)->where('is_internal_note', false))->findOrFail($attachment);

        return $file->download();
    }

    public function show(SupportTicket|int|string $ticket): View
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalShow((int) ($ticket instanceof SupportTicket ? $ticket->id : $ticket));
        }

        if (!$ticket instanceof SupportTicket) {
            $ticket = SupportTicket::findOrFail($ticket);
        }

        $tenant = $this->getTenant();
        $tenantId = $tenant->id;
        $authUser = auth()->user();

        // Security check
        if ($ticket->tenant_id != $tenantId && !$authUser?->isOwner()) {
            abort(403, __('Unauthorized access to this ticket.'));
        }

        if ($authUser && ($authUser->isCollector() || $authUser->isTechnician()) && $ticket->user_id !== $authUser->id) {
            abort(403, __('You can only access support tickets opened by you.'));
        }

        $ticket->load([
            'user',
            'publicMessages.user',
            'publicMessages.attachments'
        ]);

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.tickets.show', compact('tenant', 'currencySymbol', 'ticket'));
    }

    /**
     * Reply to an Existing Support Ticket
     */
    public function reply(Request $request, SupportTicket|int|string $ticket)
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalReply($request, (int) ($ticket instanceof SupportTicket ? $ticket->id : $ticket));
        }

        if (!$ticket instanceof SupportTicket) {
            $ticket = SupportTicket::findOrFail($ticket);
        }

        $tenant = $this->getTenant();
        $tenantId = $tenant->id;
        $authUser = auth()->user();

        if ($ticket->tenant_id != $tenantId && !$authUser?->isOwner()) {
            abort(403, __('Unauthorized access to this ticket.'));
        }

        if ($authUser && ($authUser->isCollector() || $authUser->isTechnician()) && $ticket->user_id !== $authUser->id) {
            abort(403, __('You can only access support tickets opened by you.'));
        }

        $request->validate([
            'message' => 'required|string',
            'attachments.*' => 'nullable|file|max:10240',
        ], [
            'message.required' => __('Please enter your reply message.'),
            'attachments.*.file' => __('Each attachment must be a valid file.'),
            'attachments.*.max' => __('Each attachment may not be larger than 10MB.'),
        ]);

        DB::beginTransaction();
        try {
            $message = TicketMessage::create([
                'support_ticket_id' => $ticket->id,
                'user_id' => auth()->id() ?? 1,
                'sender_type' => 'tenant',
                'message' => $request->message,
                'is_internal_note' => false,
            ]);

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store("tickets/{$ticket->id}", 'public');
                    TicketAttachment::create([
                        'ticket_message_id' => $message->id,
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'file_type' => $file->getClientOriginalExtension(),
                        'file_size' => $file->getSize(),
                    ]);
                }
            }

            // Update ticket status to in_progress or open if resolved
            $newStatus = in_array($ticket->status, ['resolved', 'closed']) ? 'open' : 'in_progress';
            $ticket->update([
                'status' => $newStatus,
                'last_reply_by' => 'tenant',
                'last_reply_at' => now(),
            ]);

            // Notify relevant recipients
            if ($ticket->reseller_id || ($ticket->user && $ticket->user->isResellerUser())) {
                $resellerUsers = User::where(function ($q) use ($ticket) {
                    if ($ticket->reseller_id) {
                        $q->where('reseller_id', $ticket->reseller_id);
                    }
                    if ($ticket->user_id) {
                        $q->orWhere('id', $ticket->user_id);
                    }
                })->get();

                if ($resellerUsers->isNotEmpty()) {
                    try {
                        Notification::send($resellerUsers, new TicketActivityNotification(
                            $ticket,
                            __('Reply on Ticket #:number', ['number' => $ticket->ticket_number]),
                            __('Support Desk replied: :message', ['message' => Str::limit($request->message, 100)]),
                            'ticket_reply',
                            auth()->user()?->name ?? __('Host ISP Support')
                        ));
                    } catch (\Throwable $ne) {
                        // Fail gracefully
                    }
                }
            } elseif (!$ticket->customer_id) {
                // Notify Super Admins only if this is a true tenant-admin-to-owner ticket
                $superAdmins = User::whereIn('role', ['owner', 'super_admin'])->get();
                if ($superAdmins->isNotEmpty()) {
                    try {
                        Notification::send($superAdmins, new TicketReplyNotification($ticket, $message, 'owner'));
                    } catch (\Throwable $e) {
                        // Ignore mailer transport issues
                    }
                }
            }

            DB::commit();

            return back()->with('success', __('Your reply has been submitted successfully.'));
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', __('Failed to send reply: :error', ['error' => $e->getMessage()]));
        }
    }

    /**
     * Quick Close Ticket
     */
    public function closeTicket(Request $request, $id)
    {
        if ($this->isResellerPortal()) {
            return $this->resellerPortalCloseTicket($request, (int) $id);
        }

        $tenant = $this->getTenant();
        $authUser = auth()->user();
        $ticket = SupportTicket::where('tenant_id', $tenant->id)->findOrFail($id);

        if ($authUser && ($authUser->isCollector() || $authUser->isTechnician()) && $ticket->user_id !== $authUser->id) {
            abort(403, __('You can only close support tickets opened by you.'));
        }

        $ticket->status = 'closed';
        $ticket->closed_at = now();
        $ticket->save();

        // Dispatch notification if reseller ticket
        if ($ticket->reseller_id || ($ticket->user && $ticket->user->isResellerUser())) {
            $resellerUsers = User::where(function ($q) use ($ticket) {
                if ($ticket->reseller_id) {
                    $q->where('reseller_id', $ticket->reseller_id);
                }
                if ($ticket->user_id) {
                    $q->orWhere('id', $ticket->user_id);
                }
            })->get();

            if ($resellerUsers->isNotEmpty()) {
                try {
                    Notification::send($resellerUsers, new TicketActivityNotification(
                        $ticket,
                        __('Ticket #:number Closed', ['number' => $ticket->ticket_number]),
                        __('Support Desk marked ticket ":subject" as closed.', ['subject' => $ticket->subject]),
                        'ticket_closed',
                        auth()->user()?->name ?? __('Host ISP Support')
                    ));
                } catch (\Throwable $ne) {
                    // Fail gracefully
                }
            }
        }

        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json([
                'success' => true,
                'message' => __('Ticket :number has been closed.', ['number' => $ticket->ticket_number]),
            ]);
        }

        return back()->with('success', __('Ticket :number has been closed.', ['number' => $ticket->ticket_number]));
    }

    /**
     * Quick Reopen Ticket
     */
    public function reopenTicket(Request $request, $id)
    {
        $tenant = $this->getTenant();
        $authUser = auth()->user();
        if ($this->isResellerPortal()) {
            [, $reseller] = $this->getResellerData();
            $ticket = $this->scopedResellerTickets($reseller)->findOrFail((int) $id);
        } else {
            $ticket = SupportTicket::where('tenant_id', $tenant->id)->findOrFail($id);
        }

        if ($authUser && ($authUser->isCollector() || $authUser->isTechnician()) && $ticket->user_id !== $authUser->id) {
            abort(403, __('You can only reopen support tickets opened by you.'));
        }

        $ticket->status = 'open';
        $ticket->closed_at = null;
        $ticket->save();

        // Dispatch notification if reseller ticket
        if ($ticket->reseller_id || ($ticket->user && $ticket->user->isResellerUser())) {
            $resellerUsers = User::where(function ($q) use ($ticket) {
                if ($ticket->reseller_id) {
                    $q->where('reseller_id', $ticket->reseller_id);
                }
                if ($ticket->user_id) {
                    $q->orWhere('id', $ticket->user_id);
                }
            })->get();

            if ($resellerUsers->isNotEmpty()) {
                try {
                    Notification::send($resellerUsers, new TicketActivityNotification(
                        $ticket,
                        __('Ticket #:number Reopened', ['number' => $ticket->ticket_number]),
                        __('Support Desk reopened ticket ":subject".', ['subject' => $ticket->subject]),
                        'ticket_reopened',
                        auth()->user()?->name ?? __('Host ISP Support')
                    ));
                } catch (\Throwable $ne) {
                    // Fail gracefully
                }
            }
        }

        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json([
                'success' => true,
                'message' => __('Ticket :number has been reopened.', ['number' => $ticket->ticket_number]),
            ]);
        }

        return back()->with('success', __('Ticket :number has been reopened.', ['number' => $ticket->ticket_number]));
    }

    /**
     * Delete Support Ticket (Super Admin / Owner only)
     */
    public function destroy(Request $request, $id)
    {
        $tenant = $this->getTenant();
        $authUser = auth()->user();

        // Strictly authorize Super Admin / ISP Admin
        if (!$authUser || !$authUser->canDeleteTickets()) {
            if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
                return response()->json([
                    'success' => false,
                    'message' => __('Unauthorized: Only Super Admin / ISP Admin can delete support tickets.'),
                ], 403);
            }
            abort(403, __('Unauthorized: Only Super Admin / ISP Admin can delete support tickets.'));
        }

        if ($this->isResellerPortal()) {
            [, $reseller] = $this->getResellerData();
            $ticket = $this->scopedResellerTickets($reseller)->findOrFail((int) $id);
        } else {
            $ticket = SupportTicket::where('tenant_id', $tenant->id)->findOrFail($id);
        }
        $ticketNumber = $ticket->ticket_number;

        DB::beginTransaction();
        try {
            // Delete associated attachment files from storage
            foreach ($ticket->messages as $msg) {
                foreach ($msg->attachments as $att) {
                    if ($att->file_path && \Illuminate\Support\Facades\Storage::disk($att->disk())->exists($att->file_path)) {
                        \Illuminate\Support\Facades\Storage::disk($att->disk())->delete($att->file_path);
                    }
                    $att->delete();
                }
                $msg->delete();
            }

            $ticket->delete();
            DB::commit();

            if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
                return response()->json([
                    'success' => true,
                    'message' => __('Ticket #:number deleted successfully.', ['number' => $ticketNumber]),
                ]);
            }

            return redirect()->route('tenant.tickets.index')->with('success', __('Ticket #:number deleted successfully.', ['number' => $ticketNumber]));
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
                return response()->json([
                    'success' => false,
                    'message' => __('Failed to delete ticket: :error', ['error' => $e->getMessage()]),
                ], 500);
            }
            return back()->with('error', __('Failed to delete ticket: :error', ['error' => $e->getMessage()]));
        }
    }

    private function scopedResellerTickets(TenantReseller $reseller): Builder
    {
        return SupportTicket::where('tenant_id', $reseller->tenant_id)
            ->where(function ($query) use ($reseller): void {
                $query->where('reseller_id', $reseller->id)
                    ->orWhereHas('customer', fn ($q) => $q->where('reseller_id', $reseller->id));
            })
            ->when(Auth::user()->isResellerCollector(), fn ($query) => $query->where('user_id', Auth::id()));
    }

    private function resellerFilters(Request $request): array
    {
        $search = $request->query('search');
        $department = $request->query('department');
        $priority = $request->query('priority');
        $status = $request->query('status');

        return [
            'search' => is_string($search) ? mb_substr(trim($search), 0, 255) : '',
            'department' => is_string($department) && isset(self::RESELLER_DEPARTMENTS[$department]) ? $department : 'all',
            'priority' => in_array($priority, ['low', 'medium', 'high', 'urgent'], true) ? $priority : 'all',
            'status' => in_array($status, ['open', 'in_progress', 'answered', 'resolved', 'closed'], true) ? $status : 'all',
        ];
    }

    private function filteredResellerTickets(TenantReseller $reseller, array $filters): Builder
    {
        ['search' => $search, 'department' => $department, 'priority' => $priority, 'status' => $status] = $filters;

        return $this->scopedResellerTickets($reseller)
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('ticket_number', 'like', "%{$search}%")->orWhere('subject', 'like', "%{$search}%")))
            ->when($department !== 'all', fn ($query) => $query->where('department', $department))
            ->when($priority !== 'all', fn ($query) => $query->where('priority', $priority))
            ->when($status !== 'all', fn ($query) => match ($status) {
                'open' => $query->open(),
                'closed' => $query->closed(),
                default => $query->where('status', $status),
            })
            ->latest('updated_at')->latest('id');
    }

    private function resellerPortalIndex(Request $request): View
    {
        [$user, $reseller, $tenant] = $this->getResellerData();
        $filters = $this->resellerFilters($request);
        $perPage = $request->integer('per_page', 20);
        $pageSizes = [10, 15, 20, 30, 50, 100, 250, 500];
        if (!in_array($perPage, $pageSizes, true)) {
            $perPage = 20;
        }
        $departments = self::RESELLER_DEPARTMENTS;
        $reportQuery = array_filter($filters, fn ($value) => $value !== '' && $value !== 'all');
        $tickets = $this->filteredResellerTickets($reseller, $filters)->paginate($perPage)->withQueryString();
        $baseCountQuery = $this->scopedResellerTickets($reseller);

        $stats = [
            'total' => (clone $baseCountQuery)->count(),
            'open' => (clone $baseCountQuery)->where('status', 'open')->count(),
            'in_progress' => (clone $baseCountQuery)->where('status', 'in_progress')->count(),
            'answered' => (clone $baseCountQuery)->where('status', 'answered')->count(),
            'urgent' => (clone $baseCountQuery)->whereIn('priority', ['urgent', 'high'])->whereNotIn('status', ['resolved', 'closed'])->count(),
            'closed' => (clone $baseCountQuery)->whereIn('status', ['resolved', 'closed'])->count(),
        ];

        return view('tenant.tickets.index', compact(
            'user',
            'reseller',
            'tenant',
            'tickets',
            'stats',
            'departments',
            'pageSizes',
            'reportQuery',
            'perPage'
        ) + $filters);
    }

    private function resellerPortalStore(Request $request): RedirectResponse
    {
        [$user, $reseller, $tenant] = $this->getResellerData();

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'department' => ['required', 'string', 'in:technical,billing,network,package,general'],
            'priority' => ['required', 'string', 'in:low,medium,high,urgent'],
            'message' => ['required', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf,txt,zip', 'max:5120'],
        ]);

        $storedPath = null;
        DB::beginTransaction();
        try {
            $ticketNumber = 'TIC-' . strtoupper(Str::random(12));

            $ticket = SupportTicket::create([
                'ticket_number' => $ticketNumber,
                'tenant_id' => $tenant->id,
                'reseller_id' => $reseller->id,
                'user_id' => $user->id,
                'department' => $validated['department'],
                'priority' => $validated['priority'],
                'status' => 'open',
                'subject' => $validated['subject'],
                'last_reply_by' => 'tenant',
                'last_reply_at' => now(),
            ]);

            $message = TicketMessage::create([
                'support_ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'sender_type' => 'tenant',
                'message' => $validated['message'],
                'is_internal_note' => false,
            ]);

            if ($request->hasFile('attachment')) {
                $storedPath = $this->storeResellerAttachment($request->file('attachment'), $ticket);
                $message->attachments()->create([
                    'file_name' => $request->file('attachment')->getClientOriginalName(),
                    'file_path' => $storedPath,
                    'file_type' => $request->file('attachment')->getMimeType(),
                    'file_size' => $request->file('attachment')->getSize(),
                ]);
            }

            try {
                TenantActivityLog::create([
                    'tenant_id' => $tenant->id,
                    'actor_type' => 'reseller',
                    'actor_id' => $user->id,
                    'actor_name' => $user->name ?? ($reseller->name ?? 'Reseller Partner'),
                    'event_type' => 'ticket_created',
                    'description' => "Reseller '{$reseller->name}' created support ticket #{$ticketNumber}: {$ticket->subject}",
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            } catch (\Throwable $e) {
                // Ignore
            }

            $tenantAdmins = User::where('tenant_id', $tenant->id)
                ->where(fn ($q) => $q->whereNull('role')->orWhereNotIn('role', ['owner', 'super_admin']))
                ->where(fn ($q) => $q->whereNull('reseller_id')->orWhere('reseller_id', 0))
                ->get();
            $tenantAdmins = app(NotificationScopeService::class)->filterRecipients($tenantAdmins, 'ticket_activity');

            if ($tenantAdmins->isNotEmpty()) {
                try {
                    Notification::send($tenantAdmins, new TicketActivityNotification(
                        $ticket,
                        "New Ticket #{$ticketNumber}",
                        "Partner '{$reseller->name}' created ticket: {$ticket->subject}",
                        'ticket_created',
                        $user->name ?? 'Reseller Partner'
                    ));
                } catch (\Throwable $ne) {
                    // Graceful
                }
            }

            DB::commit();

            return redirect()->route('tenant.tickets.show', $ticket->id)->with('success', __('Support ticket created.'));
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }
            if ($e instanceof ValidationException || $e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                throw $e;
            }
            report($e);

            return back()->withInput()->with('error', __('Unable to save the support ticket.'));
        }
    }

    private function resellerPortalShow(int $id): View
    {
        [$user, $reseller, $tenant] = $this->getResellerData();

        $ticket = $this->scopedResellerTickets($reseller)
            ->with(['customer.package', 'publicMessages.user', 'publicMessages.attachments'])
            ->findOrFail($id);

        return view('tenant.tickets.show', compact('user', 'reseller', 'tenant', 'ticket') + ['departments' => self::RESELLER_DEPARTMENTS]);
    }

    private function resellerPortalReply(Request $request, int $id): RedirectResponse
    {
        [$user, $reseller, $tenant] = $this->getResellerData();

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf,txt,zip', 'max:5120'],
        ]);

        $storedPath = null;
        DB::beginTransaction();
        try {
            $ticket = $this->scopedResellerTickets($reseller)->lockForUpdate()->findOrFail($id);
            if (!$ticket->isOpen()) {
                throw ValidationException::withMessages(['message' => __('This ticket is already closed.')]);
            }

            $message = TicketMessage::create([
                'support_ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'sender_type' => 'tenant',
                'message' => $validated['message'],
                'is_internal_note' => false,
            ]);

            if ($request->hasFile('attachment')) {
                $storedPath = $this->storeResellerAttachment($request->file('attachment'), $ticket);
                $message->attachments()->create([
                    'file_name' => $request->file('attachment')->getClientOriginalName(),
                    'file_path' => $storedPath,
                    'file_type' => $request->file('attachment')->getMimeType(),
                    'file_size' => $request->file('attachment')->getSize(),
                ]);
            }

            $ticket->update([
                'status' => 'open',
                'last_reply_by' => 'tenant',
                'last_reply_at' => now(),
            ]);

            $tenantAdmins = User::where('tenant_id', $tenant->id)
                ->where(fn ($q) => $q->whereNull('role')->orWhereNotIn('role', ['owner', 'super_admin']))
                ->where(fn ($q) => $q->whereNull('reseller_id')->orWhere('reseller_id', 0))
                ->get();
            $tenantAdmins = app(NotificationScopeService::class)->filterRecipients($tenantAdmins, 'ticket_status');

            if ($tenantAdmins->isNotEmpty()) {
                try {
                    Notification::send($tenantAdmins, new TicketActivityNotification(
                        $ticket,
                        "Reply on Ticket #{$ticket->ticket_number}",
                        "Partner '{$reseller->name}' replied: " . Str::limit($validated['message'], 100),
                        'ticket_reply',
                        $user->name ?? 'Reseller Partner'
                    ));
                } catch (\Throwable $ne) {
                    // Graceful
                }
            }

            DB::commit();

            return back()->with('success', __('Reply sent.'));
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }
            if ($e instanceof ValidationException || $e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                throw $e;
            }
            report($e);

            return back()->withInput()->with('error', __('Unable to save the support ticket.'));
        }
    }

    private function resellerPortalCloseTicket(Request $request, int $id)
    {
        [$user, $reseller, $tenant] = $this->getResellerData();

        $ticket = $this->scopedResellerTickets($reseller)->findOrFail($id);

        $changed = $this->scopedResellerTickets($reseller)->whereKey($ticket->id)->open()->update([
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        if (!$changed) {
            return $request->expectsJson()
                ? response()->json(['success' => true, 'message' => __('This ticket is already closed.')])
                : back()->with('success', __('This ticket is already closed.'));
        }

        $tenantAdmins = User::where('tenant_id', $tenant->id)
            ->where(fn ($q) => $q->whereNull('role')->orWhereNotIn('role', ['owner', 'super_admin']))
            ->where(fn ($q) => $q->whereNull('reseller_id')->orWhere('reseller_id', 0))
            ->get();
        $tenantAdmins = app(NotificationScopeService::class)->filterRecipients($tenantAdmins, 'ticket_status');

        if ($tenantAdmins->isNotEmpty()) {
            try {
                Notification::send($tenantAdmins, new TicketActivityNotification(
                    $ticket,
                    "Ticket #{$ticket->ticket_number} Closed",
                    "Partner '{$reseller->name}' marked ticket as closed.",
                    'ticket_closed',
                    $user->name ?? 'Reseller Partner'
                ));
            } catch (\Throwable $ne) {
                // Graceful
            }
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('Ticket closed.'),
            ]);
        }

        return back()->with('success', __('Ticket closed.'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        if ($this->isResellerPortal()) {
            [$user, $reseller, $tenant] = $this->getResellerData();
            $fileName = 'reseller_tickets_' . now()->format('Ymd_His') . '.csv';
            $tickets = $this->filteredResellerTickets($reseller, $this->resellerFilters($request))->cursor();
        } else {
            $tenant = $this->getTenant();
            $authUser = auth()->user();
            $fileName = 'support_tickets_' . now()->format('Ymd_His') . '.csv';
            $query = SupportTicket::where('tenant_id', $tenant->id)->latest('updated_at');
            if ($authUser && ($authUser->isCollector() || $authUser->isTechnician())) {
                $query->where('user_id', $authUser->id);
            }
            $tickets = $query->cursor();
        }

        return response()->streamDownload(function () use ($tickets) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['#', 'Ticket ID', 'Subject', 'Department', 'Priority', 'Status', 'Last Reply', 'Created At'], escape: '');

            foreach ($tickets as $index => $t) {
                $subject = preg_match('/^(?:\s*[=+@-]|[\t\r\n])/', $t->subject) ? "'" . $t->subject : $t->subject;
                fputcsv($handle, [
                    $index + 1,
                    $t->ticket_number,
                    $subject,
                    ucfirst($t->department),
                    strtoupper($t->priority),
                    strtoupper($t->status),
                    $t->last_reply_at ? $t->last_reply_at->format('Y-m-d H:i') : 'N/A',
                    $t->created_at->format('Y-m-d H:i'),
                ], escape: '');
            }
            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    public function printReport(Request $request): View
    {
        if ($this->isResellerPortal()) {
            [$user, $reseller, $tenant] = $this->getResellerData();
            $tickets = $this->filteredResellerTickets($reseller, $this->resellerFilters($request))->get();

            return view('tenant.tickets.print', compact('user', 'reseller', 'tenant', 'tickets') + ['departments' => self::RESELLER_DEPARTMENTS]);
        }

        $tenant = $this->getTenant();
        $user = auth()->user();
        $query = SupportTicket::where('tenant_id', $tenant->id)->latest('updated_at');
        if ($user && ($user->isCollector() || $user->isTechnician())) {
            $query->where('user_id', $user->id);
        }
        $tickets = $query->get();

        return view('tenant.tickets.print', [
            'user' => $user,
            'reseller' => null,
            'tenant' => $tenant,
            'tickets' => $tickets,
            'departments' => self::RESELLER_DEPARTMENTS,
        ]);
    }

    private function resellerPortalDownloadAttachment(int $id, int $attachment): StreamedResponse
    {
        [, $reseller] = $this->getResellerData();
        $ticket = $this->scopedResellerTickets($reseller)->findOrFail($id);
        $file = TicketAttachment::whereHas('message', fn ($query) => $query
            ->where('support_ticket_id', $ticket->id)->where('is_internal_note', false))->findOrFail($attachment);

        return $file->download();
    }

    private function storeResellerAttachment(UploadedFile $file, SupportTicket $ticket): string
    {
        $path = $file->store('private-ticket-attachments/' . $ticket->id, 'local');
        if (!$path) {
            throw ValidationException::withMessages(['attachment' => __('Unable to save the support ticket.')]);
        }

        return $path;
    }

    public function getTopbarMessages(Request $request): JsonResponse
    {
        if ($this->isResellerPortal()) {
            [$user, $reseller, $tenant] = $this->getResellerData();
            $ticketsQuery = $this->scopedResellerTickets($reseller);
            $resellerId = (int) $reseller->id;
        } else {
            $tenant = $this->getTenant();
            $authUser = auth()->user();
            $resellerId = null;
            $ticketsQuery = SupportTicket::where('tenant_id', $tenant->id);
            if ($authUser && ($authUser->isCollector() || $authUser->isTechnician())) {
                $ticketsQuery->where('user_id', $authUser->id);
            }
        }

        $answeredCount = (clone $ticketsQuery)->where('status', 'answered')->count();
        $totalOpen = (clone $ticketsQuery)->whereIn('status', ['open', 'in_progress', 'answered'])->count();

        $recentTickets = (clone $ticketsQuery)
            ->with(['latestPublicMessage.user'])
            ->latest('updated_at')
            ->take(8)
            ->get()
            ->map(function ($ticket) use ($resellerId) {
                $latestMsg = $ticket->latestPublicMessage;
                $isFromHost = $latestMsg
                    ? ($resellerId !== null
                        ? ($latestMsg->sender_type !== 'reseller' && (int) $latestMsg->user?->reseller_id !== $resellerId)
                        : ($latestMsg->sender_type !== 'reseller'))
                    : false;
                $excerpt = $latestMsg ? Str::limit(strip_tags($latestMsg->message), 70) : __('No messages yet');
                $senderName = $latestMsg?->user?->name ?? ($isFromHost ? __('ISP Support') : __('Reseller'));

                return [
                    'id' => $ticket->id,
                    'ticket_number' => $ticket->ticket_number,
                    'subject' => $ticket->subject,
                    'department' => ucfirst($ticket->department),
                    'priority' => strtoupper($ticket->priority),
                    'status' => $ticket->status,
                    'is_answered' => $ticket->status === 'answered',
                    'last_message' => $excerpt,
                    'sender_name' => $senderName,
                    'is_from_host' => $isFromHost,
                    'time_ago' => $ticket->updated_at ? $ticket->updated_at->locale(app()->getLocale())->diffForHumans() : '',
                    'url' => route('tenant.tickets.show', $ticket->id),
                ];
            });

        return response()->json([
            'unread_count' => $answeredCount,
            'total_open' => $totalOpen,
            'tickets' => $recentTickets,
        ]);
    }
}
