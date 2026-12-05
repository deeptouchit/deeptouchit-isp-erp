<?php

namespace App\Http\Controllers\CustomerPortal;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\TicketMessage;
use App\Models\TicketAttachment;
use App\Services\Network\MikrotikApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CustomerPortalServicesController extends Controller
{
    private function account()
    {
        return Auth::guard('customer')->user();
    }

    public function dashboard(Tenant $tenant)
    {
        $account = $this->account();
        $customer = $account->customer()->with(['package', 'zone', 'router'])->firstOrFail();
        abort_unless((int) $customer->tenant_id === (int) $tenant->id, 404);
        $recentPayments = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->where('customer_id', $account->customer_id)->latest('paid_at')->latest('id')->limit(3)->get();
        $recentTickets = Schema::hasColumn('support_tickets', 'customer_id')
            ? SupportTicket::where('tenant_id', $tenant->id)
                ->where('customer_id', $account->customer_id)->latest('updated_at')->latest('id')->limit(3)->get()
            : collect();
        $nextInvoice = TenantCustomerInvoice::where('tenant_id', $tenant->id)
            ->where('customer_id', $account->customer_id)
            ->whereIn('status', ['issued', 'partial', 'partially_paid', 'overdue', 'unpaid'])
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')
            ->latest('id')
            ->first();

        $usageSummary = $this->resolveRealTimeMonthlyUsage($tenant, $customer);

        return view('customer-portal.dashboard', compact('tenant', 'customer', 'recentPayments', 'recentTickets', 'nextInvoice', 'usageSummary'));
    }

    private function resolveRealTimeMonthlyUsage(Tenant $tenant, $customer): array
    {
        $username = trim((string) ($customer->username ?? ''));
        $monthStart = now()->startOfMonth();
        $closedBytes = 0;
        $activeRadacctBytes = 0;
        $hasActiveRadacct = false;

        if ($username !== '' && Schema::hasTable('radacct')) {
            try {
                $closedBytes = (int) DB::table('radacct')
                    ->where('tenant_id', $tenant->id)
                    ->where('username', $username)
                    ->whereNotNull('acctstoptime')
                    ->where('acctstarttime', '>=', $monthStart)
                    ->selectRaw('COALESCE(SUM(COALESCE(acctinputoctets, 0) + COALESCE(acctoutputoctets, 0)), 0) as total_bytes')
                    ->value('total_bytes');

                $activeRadacctBytes = (int) DB::table('radacct')
                    ->where('tenant_id', $tenant->id)
                    ->where('username', $username)
                    ->whereNull('acctstoptime')
                    ->selectRaw('COALESCE(SUM(COALESCE(acctinputoctets, 0) + COALESCE(acctoutputoctets, 0)), 0) as total_bytes')
                    ->value('total_bytes');

                $hasActiveRadacct = DB::table('radacct')
                    ->where('tenant_id', $tenant->id)
                    ->where('username', $username)
                    ->whereNull('acctstoptime')
                    ->exists();
            } catch (\Throwable) {
                // Keep zero if radacct is unavailable
            }
        }

        $liveBytes = 0;
        $isLiveOnline = strtolower((string) ($customer->online_status ?? '')) === 'online' || $hasActiveRadacct;

        if ($username !== '' && $customer->router) {
            try {
                $live = app(MikrotikApiService::class)->getLivePppoeTraffic($customer->router, $username);
                if (!empty($live['success'])) {
                    $isLiveOnline = !empty($live['is_online']) || $hasActiveRadacct;
                    $liveBytes = (int) ($live['total_rx_bytes'] ?? 0) + (int) ($live['total_tx_bytes'] ?? 0);
                }
            } catch (\Throwable) {
                // Keep radacct / DB fallback if router is unreachable
            }
        }

        $totalBytes = $closedBytes + max($activeRadacctBytes, $liveBytes);
        if ($totalBytes <= 0 && (float) ($customer->used_mb ?? 0) > 0) {
            $totalBytes = (int) round((float) $customer->used_mb * 1024 * 1024);
        }

        return [
            'used_bytes' => $totalBytes,
            'used_gb' => round($totalBytes / (1024 * 1024 * 1024), 2),
            'is_online' => $isLiveOnline,
        ];
    }

    public function package(Tenant $tenant)
    {
        $customer = $this->account()->customer()->with(['package', 'zone'])->firstOrFail();
        abort_unless((int) $customer->tenant_id === (int) $tenant->id, 404);
        return view('customer-portal.services.package', compact('tenant', 'customer'));
    }

    public function profile(Tenant $tenant)
    {
        $account = $this->account();
        $customer = $account->customer()->with(['package', 'zone'])->firstOrFail();
        abort_unless((int) $customer->tenant_id === (int) $tenant->id, 404);

        return view('customer-portal.services.profile', compact('tenant', 'account', 'customer'));
    }

    public function payments(Tenant $tenant)
    {
        $account = $this->account();
        $payments = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->where('customer_id', $account->customer_id)
            ->latest('paid_at')->latest('id')->paginate(10);
        return view('customer-portal.services.payments', compact('tenant', 'payments'));
    }

    public function payment(Tenant $tenant, TenantCustomerPayment $payment)
    {
        abort_unless((int) $payment->tenant_id === (int) $tenant->id, 404);
        abort_unless((int) $payment->customer_id === (int) $this->account()->customer_id, 404);
        $payment->load(['invoice', 'customer']);

        return view('customer-portal.services.payment', compact('tenant', 'payment'));
    }

    public function tickets(Tenant $tenant)
    {
        $account = $this->account();
        $tickets = SupportTicket::where('tenant_id', $tenant->id)
            ->where('customer_id', $account->customer_id)
            ->latest('updated_at')->paginate(10);
        return view('customer-portal.services.tickets', compact('tenant', 'tickets'));
    }

    public function createTicket(Request $request, Tenant $tenant)
    {
        $account = $this->account();
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'department' => ['required', Rule::in(['general', 'technical', 'billing', 'payment_gateway'])],
            'priority' => ['required', Rule::in(['low', 'medium', 'high'])],
            'message' => ['required', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf,txt'],
        ]);

        $ticket = SupportTicket::create([
            'tenant_id' => $tenant->id,
            'customer_id' => $account->customer_id,
            'ticket_number' => 'CUS-' . date('y') . '-' . strtoupper(Str::random(6)),
            'subject' => $data['subject'],
            'department' => $data['department'],
            'priority' => $data['priority'],
            'status' => 'open',
            'last_reply_by' => 'customer',
            'last_reply_at' => now(),
        ]);

        TicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'sender_type' => 'customer',
            'sender_id' => $account->id,
            'message' => $data['message'],
            'is_internal_note' => false,
        ]);
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $message = TicketMessage::where('support_ticket_id', $ticket->id)->latest('id')->firstOrFail();
            $path = $file->store('private-ticket-attachments', 'local');
            TicketAttachment::create(['ticket_id' => $ticket->id, 'ticket_message_id' => $message->id, 'file_name' => $file->getClientOriginalName(), 'file_path' => $path, 'file_size' => $file->getSize(), 'mime_type' => $file->getMimeType(), 'file_type' => $file->extension()]);
        }

        return redirect()->route('customer.portal.ticket', ['tenant' => $tenant->slug, 'ticket' => $ticket->id])->with('success', 'Your support ticket has been created.');
    }

    public function ticket(Tenant $tenant, SupportTicket $ticket)
    {
        abort_unless((int) $ticket->tenant_id === (int) $tenant->id && (int) $ticket->customer_id === (int) $this->account()->customer_id, 404);
        $ticket->load(['publicMessages.attachments']);
        return view('customer-portal.services.ticket', compact('tenant', 'ticket'));
    }

    public function downloadAttachment(Tenant $tenant, SupportTicket $ticket, TicketAttachment $attachment)
    {
        abort_unless((int) $ticket->tenant_id === (int) $tenant->id && (int) $ticket->customer_id === (int) $this->account()->customer_id, 404);
        abort_unless((int) $attachment->ticket_id === (int) $ticket->id, 404);
        return $attachment->download();
    }
}
