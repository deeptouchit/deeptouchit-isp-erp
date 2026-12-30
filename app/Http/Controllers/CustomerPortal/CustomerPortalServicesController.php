<?php

namespace App\Http\Controllers\CustomerPortal;

use App\Http\Controllers\Controller;
use App\Models\SmsLog;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\TenantCustomerTrafficSample;
use App\Models\TenantCustomerTrafficMonthly;
use App\Models\TenantInternetPackage;
use App\Models\TenantOffer;
use App\Models\TicketMessage;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Notifications\TicketActivityNotification;
use App\Services\CustomerPortal\CustomerPackageChangeService;
use App\Services\Network\MikrotikApiService;
use App\Services\Payment\BkashPaymentService;
use App\Support\DefaultCustomerPortalFaqs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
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
        $closedDownloadBytes = 0;
        $closedUploadBytes = 0;
        $activeRadacctDownloadBytes = 0;
        $activeRadacctUploadBytes = 0;
        $hasActiveRadacct = false;

        if ($username !== '' && Schema::hasTable('radacct')) {
            try {
                $closedRow = DB::table('radacct')
                    ->where('tenant_id', $tenant->id)
                    ->where('username', $username)
                    ->whereNotNull('acctstoptime')
                    ->where('acctstarttime', '>=', $monthStart)
                    ->selectRaw('COALESCE(SUM(COALESCE(acctoutputoctets, 0)), 0) as dl_bytes, COALESCE(SUM(COALESCE(acctinputoctets, 0)), 0) as ul_bytes')
                    ->first();
                $closedDownloadBytes = (int) ($closedRow->dl_bytes ?? 0);
                $closedUploadBytes = (int) ($closedRow->ul_bytes ?? 0);

                $activeRow = DB::table('radacct')
                    ->where('tenant_id', $tenant->id)
                    ->where('username', $username)
                    ->whereNull('acctstoptime')
                    ->selectRaw('COALESCE(SUM(COALESCE(acctoutputoctets, 0)), 0) as dl_bytes, COALESCE(SUM(COALESCE(acctinputoctets, 0)), 0) as ul_bytes')
                    ->first();
                $activeRadacctDownloadBytes = (int) ($activeRow->dl_bytes ?? 0);
                $activeRadacctUploadBytes = (int) ($activeRow->ul_bytes ?? 0);

                $hasActiveRadacct = DB::table('radacct')
                    ->where('tenant_id', $tenant->id)
                    ->where('username', $username)
                    ->whereNull('acctstoptime')
                    ->exists();
            } catch (\Throwable) {
                // Keep zero if radacct is unavailable
            }
        }

        // Monthly persisted telemetry is the authoritative dashboard summary
        // when the collector has produced an aggregate for this billing cycle.
        if (Schema::hasTable('tenant_customer_traffic_monthly')) {
            $monthly = TenantCustomerTrafficMonthly::where('tenant_id', $tenant->id)
                ->where('customer_id', $customer->id)
                ->where('billing_month', $monthStart->toDateString())
                ->first();
            if ($monthly) {
                $closedDownloadBytes = (int) $monthly->tx_bytes;
                $closedUploadBytes = (int) $monthly->rx_bytes;
            }
        }

        $liveDownloadBytes = 0;
        $liveUploadBytes = 0;
        $liveRxMbps = 0.0;
        $liveTxMbps = 0.0;
        $liveRxHuman = '0.00 Mbps';
        $liveTxHuman = '0.00 Mbps';
        $uptime = null;
        $connectedSince = null;
        $isLiveOnline = strtolower((string) ($customer->online_status ?? '')) === 'online' || $hasActiveRadacct;

        if ($hasActiveRadacct && $username !== '' && Schema::hasTable('radacct')) {
            try {
                $start = DB::table('radacct')
                    ->where('tenant_id', $tenant->id)
                    ->where('username', $username)
                    ->whereNull('acctstoptime')
                    ->orderByDesc('acctstarttime')
                    ->value('acctstarttime');
                if ($start) {
                    $dt = \Carbon\Carbon::parse($start);
                    $connectedSince = $dt->isToday()
                        ? __('Today') . ', ' . $dt->format('h:i A')
                        : $dt->format('d M, h:i A');
                }
            } catch (\Throwable) {
                // ignore
            }
        }

        if ($username !== '' && $customer->router) {
            try {
                $live = app(MikrotikApiService::class)->getLivePppoeTraffic($customer->router, $username);
                if (!empty($live['success'])) {
                    $isLiveOnline = !empty($live['is_online']) || $hasActiveRadacct;
                    $liveDownloadBytes = (int) ($live['total_tx_bytes'] ?? 0);
                    $liveUploadBytes = (int) ($live['total_rx_bytes'] ?? 0);
                    $liveTxMbps = (float) ($live['tx_mbps'] ?? 0.0);
                    $liveRxMbps = (float) ($live['rx_mbps'] ?? 0.0);
                    $liveTxHuman = (string) ($live['tx_human'] ?? '0.00 Mbps');
                    $liveRxHuman = (string) ($live['rx_human'] ?? '0.00 Mbps');
                    $uptime = !empty($live['uptime']) && $live['uptime'] !== 'Offline' ? (string) $live['uptime'] : null;
                }
            } catch (\Throwable) {
                // Keep radacct / DB fallback if router is unreachable
            }
        }

        $activeDownload = max($activeRadacctDownloadBytes, $liveDownloadBytes);
        $activeUpload = max($activeRadacctUploadBytes, $liveUploadBytes);

        $downloadBytes = $closedDownloadBytes + $activeDownload;
        $uploadBytes = $closedUploadBytes + $activeUpload;
        $totalBytes = $downloadBytes + $uploadBytes;

        if ($totalBytes <= 0 && (float) ($customer->used_mb ?? 0) > 0) {
            $totalBytes = (int) round((float) $customer->used_mb * 1024 * 1024);
            $downloadBytes = $totalBytes;
        }

        $downloadPct = $totalBytes > 0 ? min(100, max(1, (int) round(($downloadBytes / $totalBytes) * 100))) : 0;
        $pkgMaxMbps = max(10, (float) ($customer->package?->download_speed ?: 50));
        $currentSpeedMbps = round($liveTxMbps, 2);
        $speedRatio = $currentSpeedMbps > 0 ? min(1, $currentSpeedMbps / $pkgMaxMbps) : 0;
        $needleAngle = -120 + (int) round($speedRatio * 240);

        if ($connectedSince === null && is_string($uptime) && $uptime !== '') {
            if (preg_match('/^(?:(\d+)w)?(?:(\d+)d)?(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/i', trim($uptime), $m)) {
                $seconds = ((int) ($m[1] ?? 0) * 604800)
                    + ((int) ($m[2] ?? 0) * 86400)
                    + ((int) ($m[3] ?? 0) * 3600)
                    + ((int) ($m[4] ?? 0) * 60)
                    + (int) ($m[5] ?? 0);
                if ($seconds > 0) {
                    $dt = now()->subSeconds($seconds);
                    if ($dt->isToday()) {
                        $connectedSince = __('Today') . ', ' . $dt->format('h:i A');
                    } elseif ($dt->isYesterday()) {
                        $connectedSince = __('Yesterday') . ', ' . $dt->format('h:i A');
                    } else {
                        $connectedSince = $dt->format('d M, h:i A');
                    }
                }
            }
        }

        return [
            'used_bytes' => $totalBytes,
            'used_gb' => round($totalBytes / (1024 * 1024 * 1024), 2),
            'download_gb' => round($downloadBytes / (1024 * 1024 * 1024), 2),
            'upload_gb' => round($uploadBytes / (1024 * 1024 * 1024), 2),
            'download_pct' => $downloadPct,
            'is_online' => $isLiveOnline,
            'current_speed_mbps' => $currentSpeedMbps,
            'download_human' => $liveTxHuman,
            'upload_human' => $liveRxHuman,
            'needle_angle' => $needleAngle,
            'uptime' => $uptime,
            'connected_since' => $connectedSince ?? ($isLiveOnline ? __('Online') : __('Offline')),
        ];
    }

    public function package(Tenant $tenant)
    {
        $customer = $this->account()->customer()->with(['package', 'zone', 'router'])->firstOrFail();
        abort_unless((int) $customer->tenant_id === (int) $tenant->id, 404);
        $usageSummary = $this->resolveRealTimeMonthlyUsage($tenant, $customer);

        return view('customer-portal.services.package', compact('tenant', 'customer', 'usageSummary'));
    }

    public function packageLive(Tenant $tenant)
    {
        $customer = $this->account()->customer()->with(['package', 'router'])->firstOrFail();
        abort_unless((int) $customer->tenant_id === (int) $tenant->id, 404);

        return response()->json($this->resolveRealTimeMonthlyUsage($tenant, $customer));
    }

    public function trafficHistory(Tenant $tenant)
    {
        $customer = $this->account()->customer()->firstOrFail();
        abort_unless((int) $customer->tenant_id === (int) $tenant->id, 404);
        $month = request()->date('month')?->startOfMonth() ?? now()->startOfMonth();
        $samples = TenantCustomerTrafficSample::where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)->where('billing_month', $month->toDateString())
            ->orderBy('sampled_at')->get(['sampled_at', 'rx_bps', 'tx_bps', 'rx_bytes', 'tx_bytes', 'status']);
        $aggregate = TenantCustomerTrafficMonthly::where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)->where('billing_month', $month->toDateString())->first();
        return response()->json(['success' => true, 'month' => $month->toDateString(), 'samples' => $samples, 'aggregate' => $aggregate]);
    }

    public function packageChange(Tenant $tenant, CustomerPackageChangeService $packageService)
    {
        $customer = $this->account()->customer()->with(['package', 'reseller'])->firstOrFail();
        abort_unless((int) $customer->tenant_id === (int) $tenant->id, 404);

        $packages = TenantInternetPackage::query()
            ->where('tenant_id', $tenant->id)
            ->when(Schema::hasColumn('tenant_internet_packages', 'is_active'), fn ($q) => $q->where('is_active', true))
            ->when(! empty($customer->reseller_id) && Schema::hasColumn('tenant_internet_packages', 'allow_resellers'), fn ($q) => $q->where('allow_resellers', true))
            ->orderBy('price')
            ->get()
            ->filter(fn (TenantInternetPackage $pkg) => (int) $pkg->id !== (int) ($customer->package_id ?: $customer->internet_package_id))
            ->values();

        $quotes = $packages->mapWithKeys(fn (TenantInternetPackage $pkg): array => [
            $pkg->id => $packageService->calculateQuote($customer, $pkg),
        ]);

        return view('customer-portal.services.package-change', compact('tenant', 'customer', 'packages', 'quotes'));
    }

    public function submitPackageChange(Request $request, Tenant $tenant, CustomerPackageChangeService $packageService)
    {
        $customer = $this->account()->customer()->with(['package', 'router'])->firstOrFail();
        abort_unless((int) $customer->tenant_id === (int) $tenant->id, 404);

        $data = $request->validate([
            'package_id' => ['required', 'integer'],
            'upgrade_mode' => ['nullable', Rule::in(['keep_expiry_pay', 'adjust_expiry'])],
        ]);

        $newPackage = TenantInternetPackage::query()
            ->where('tenant_id', $tenant->id)
            ->when(Schema::hasColumn('tenant_internet_packages', 'is_active'), fn ($q) => $q->where('is_active', true))
            ->findOrFail((int) $data['package_id']);

        if ((int) $newPackage->id === (int) ($customer->package_id ?: $customer->internet_package_id)) {
            return back()->with('error', __('You are already subscribed to this package.'));
        }

        $quote = $packageService->calculateQuote($customer, $newPackage);

        if ($quote['direction'] === 'downgrade' || $quote['direction'] === 'same') {
            $packageService->applyPackageChange($tenant, $customer, $newPackage, 'adjust_expiry');

            return redirect()
                ->route('customer.portal.package')
                ->with('success', __('Package changed to :pkg. New validity until :date.', [
                    'pkg' => $newPackage->name,
                    'date' => $quote['adjusted_expiry_formatted'],
                ]));
        }

        $mode = $data['upgrade_mode'] ?? 'adjust_expiry';
        if ($mode === 'adjust_expiry') {
            if ($quote['remaining_days'] <= 0) {
                return back()->with('error', __('Your current validity has expired. Please pay the upgrade amount via bKash to activate.'));
            }

            $packageService->applyPackageChange($tenant, $customer, $newPackage, 'adjust_expiry');

            return redirect()
                ->route('customer.portal.package')
                ->with('success', __('Package upgraded to :pkg. Validity adjusted to :date.', [
                    'pkg' => $newPackage->name,
                    'date' => $quote['adjusted_expiry_formatted'],
                ]));
        }

        $amount = (float) $quote['upgrade_difference'];
        $callbackUrl = route('customer.portal.package.change.callback', [
            'package' => $newPackage->id,
        ]);

        $bkash = new BkashPaymentService($tenant->id);
        $session = $bkash->createGenericCheckoutSession($amount, $customer->customer_id . '-UPG', $callbackUrl, 'PKG');
        $redirectUrl = $session['redirect_url'] ?? $session['bkash_url'] ?? null;

        if (! empty($session['success']) && ! empty($redirectUrl)) {
            $request->session()->put('portal_pkg_upgrade_' . $customer->id . '_' . $newPackage->id, [
                'amount' => $amount,
                'payment_id' => $session['payment_id'] ?? null,
            ]);

            return redirect()->away($redirectUrl);
        }

        return back()->with('error', $session['message'] ?? __('Unable to initiate bKash payment for package upgrade.'));
    }

    public function packageChangeCallback(Request $request, Tenant $tenant, TenantInternetPackage $package, CustomerPackageChangeService $packageService)
    {
        $customer = $this->account()->customer()->with(['package', 'router'])->firstOrFail();
        abort_unless((int) $customer->tenant_id === (int) $tenant->id && (int) $package->tenant_id === (int) $tenant->id, 404);

        $status = strtolower((string) $request->query('status', ''));
        $paymentId = trim((string) $request->query('paymentID', ''));

        if ($status !== 'success' || $paymentId === '') {
            return redirect()
                ->route('customer.portal.package.change')
                ->with('error', __('Package upgrade payment was cancelled or not completed.'));
        }

        $bkash = new BkashPaymentService($tenant->id);
        $exec = $bkash->executeTokenizedPayment($paymentId);

        if (empty($exec['success'])) {
            return redirect()
                ->route('customer.portal.package.change')
                ->with('error', $exec['message'] ?? __('bKash payment verification failed.'));
        }

        $sessionKey = 'portal_pkg_upgrade_' . $customer->id . '_' . $package->id;
        $pending = $request->session()->pull($sessionKey);
        $paidAmount = (float) ($exec['amount'] ?? ($pending['amount'] ?? $packageService->calculateQuote($customer, $package)['upgrade_difference']));
        $txId = (string) ($exec['trx_id'] ?? $paymentId);

        $quote = $packageService->applyPackageChange($tenant, $customer, $package, 'keep_expiry_pay', 'bkash', $txId, $paidAmount);

        return redirect()
            ->route('customer.portal.package')
            ->with('success', __('Package upgraded to :pkg! Validity remains until :date.', [
                'pkg' => $package->name,
                'date' => $quote['keep_expiry_formatted'],
            ]));
    }

    public function routerLogin(Tenant $tenant)
    {
        $customer = $this->account()->customer()->with(['package', 'router'])->firstOrFail();
        abort_unless((int) $customer->tenant_id === (int) $tenant->id, 404);

        return view('customer-portal.services.router-login', compact('tenant', 'customer'));
    }

    public function about(Tenant $tenant)
    {
        $customer = $this->account()->customer()->firstOrFail();
        abort_unless((int) $customer->tenant_id === (int) $tenant->id, 404);

        return view('customer-portal.services.about', compact('tenant', 'customer'));
    }

    public function profile(Tenant $tenant)
    {
        $account = $this->account();
        $customer = $account->customer()->with(['package', 'zone', 'reseller'])->firstOrFail();
        abort_unless((int) $customer->tenant_id === (int) $tenant->id, 404);

        return view('customer-portal.services.profile', compact('tenant', 'account', 'customer'));
    }

    public function updateProfile(Request $request, Tenant $tenant)
    {
        $account = $this->account();
        $customer = $account->customer()->firstOrFail();
        abort_unless((int) $customer->tenant_id === (int) $tenant->id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,20}$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $updates = [
            'name' => trim($validated['name']),
            'email' => filled($validated['email'] ?? null) ? trim((string) $validated['email']) : null,
            'phone' => trim($validated['phone']),
        ];

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'png');
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'png';
            }

            $relativeDir = "uploads/customers/{$tenant->id}";
            $targetDir = public_path($relativeDir);
            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $filename = Str::random(32) . '.' . $ext;
            $file->move($targetDir, $filename);
            $newRelativePath = "{$relativeDir}/{$filename}";

            $oldPhoto = trim((string) ($customer->photo ?? ''));
            if ($oldPhoto !== '' && $oldPhoto !== $newRelativePath && str_starts_with($oldPhoto, 'uploads/customers/')) {
                $oldFullPath = public_path($oldPhoto);
                if (is_file($oldFullPath)) {
                    @unlink($oldFullPath);
                }
            }

            $oldAvatarPath = trim((string) ($customer->avatar_path ?? ''));
            if ($oldAvatarPath !== '' && $oldAvatarPath !== $newRelativePath && ! str_starts_with($oldAvatarPath, 'uploads/customers/')) {
                Storage::disk('public')->delete($oldAvatarPath);
            }

            $updates['photo'] = $newRelativePath;
            $updates['avatar_path'] = $newRelativePath;
        }

        $customer->update($updates);

        return redirect()
            ->route('customer.portal.profile')
            ->with('success', __('Profile updated successfully.'));
    }

    public function payments(Tenant $tenant)
    {
        $account = $this->account();
        $payments = TenantCustomerPayment::where('tenant_id', $tenant->id)
            ->where('customer_id', $account->customer_id)
            ->latest('paid_at')->latest('id')->paginate(10);
        return view('customer-portal.services.payments', compact('tenant', 'payments'));
    }

    public function messages(Tenant $tenant)
    {
        $account = $this->account();
        abort_if((int) $account->tenant_id !== (int) $tenant->id, 403);

        $messages = \Illuminate\Support\Facades\Schema::hasTable('sms_logs')
            && \Illuminate\Support\Facades\Schema::hasColumns('sms_logs', ['tenant_id', 'customer_id'])
            ? SmsLog::where('tenant_id', $tenant->id)
                ->where('customer_id', $account->customer_id)
                ->latest('id')
                ->paginate(15)
            : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);

        return view('customer-portal.services.messages', compact('tenant', 'messages'));
    }

    public function offers(Tenant $tenant)
    {
        $account = $this->account();
        abort_if((int) $account->tenant_id !== (int) $tenant->id, 403);

        $offers = \Illuminate\Support\Facades\Schema::hasTable('tenant_offers')
            ? TenantOffer::where('tenant_id', $tenant->id)
                ->active()
                ->orderBy('sort_order')
                ->latest('id')
                ->paginate(12)
            : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 12);

        return view('customer-portal.services.offers', compact('tenant', 'offers'));
    }

    public function payment(Tenant $tenant, TenantCustomerPayment $payment)
    {
        abort_unless((int) $payment->tenant_id === (int) $tenant->id, 404);
        abort_unless((int) $payment->customer_id === (int) $this->account()->customer_id, 404);
        $payment->load(['invoice.payments', 'customer']);

        return view('customer-portal.services.payment', compact('tenant', 'payment'));
    }

    public function tickets(Tenant $tenant)
    {
        $account = $this->account();
        $customer = $account->customer()->with('reseller')->first();
        $tickets = SupportTicket::where('tenant_id', $tenant->id)
            ->where('customer_id', $account->customer_id)
            ->latest('updated_at')
            ->latest('id')
            ->limit(1)
            ->get();

        $resellerHotline = trim((string) ($customer?->reseller?->support_hotline ?? ''));
        $resellerMobile = trim((string) ($customer?->reseller?->mobile ?? ''));
        $hotline = trim((string) ($tenant->support_hotline ?? ''));
        $primaryPhone = trim((string) ($tenant->phone ?? ''));

        $supportPhone = $resellerHotline !== ''
            ? $resellerHotline
            : ($resellerMobile !== '' ? $resellerMobile : ($hotline !== '' ? $hotline : $primaryPhone));
        $supportPhoneDial = preg_replace('/[^0-9+]/', '', $supportPhone) ?: '';
        $dashboardFaqs = DefaultCustomerPortalFaqs::forTenant($tenant->id, true);

        return view('customer-portal.services.tickets', compact('tenant', 'tickets', 'supportPhone', 'supportPhoneDial', 'dashboardFaqs'));
    }

    public function faq(Tenant $tenant)
    {
        $faqs = DefaultCustomerPortalFaqs::forTenant($tenant->id, false);
        $groupedFaqs = $faqs->groupBy('category');

        return view('customer-portal.services.faq', compact('tenant', 'faqs', 'groupedFaqs'));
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
            'reseller_id' => $account->customer?->reseller_id,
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

        $this->notifyTicketStaff(
            $tenant,
            $ticket,
            __('New Support Ticket') . ' #' . $ticket->ticket_number,
            $ticket->subject,
            'ticket_created',
            $account->customer?->name ?: ($account->login_identifier ?: __('Customer'))
        );

        try {
            app(\App\Services\Support\LiveChatAutoReplyService::class)
                ->forwardNewTicketToWhatsApp($tenant, $ticket, $account->customer, (string) $data['message'], false);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Support ticket WhatsApp forward failed: ' . $e->getMessage());
        }

        return redirect()->route('customer.portal.ticket', ['ticket' => $ticket->id])->with('success', 'Your support ticket has been created.');
    }

    public function ticket(Tenant $tenant, SupportTicket $ticket)
    {
        abort_unless((int) $ticket->tenant_id === (int) $tenant->id && (int) $ticket->customer_id === (int) $this->account()->customer_id, 404);
        $ticket->load(['publicMessages.attachments']);
        return view('customer-portal.services.ticket', compact('tenant', 'ticket'));
    }

    public function liveChat(Tenant $tenant)
    {
        $account = $this->account();
        $ticket = SupportTicket::where('tenant_id', $tenant->id)
            ->where('customer_id', $account->customer_id)
            ->whereIn('status', ['open', 'in_progress'])
            ->latest('updated_at')
            ->latest('id')
            ->first();

        if (! $ticket) {
            $ticket = SupportTicket::create([
                'tenant_id' => $tenant->id,
                'customer_id' => $account->customer_id,
                'reseller_id' => $account->customer?->reseller_id,
                'ticket_number' => 'CUS-' . date('y') . '-' . strtoupper(Str::random(6)),
                'subject' => __('Live Support Chat'),
                'department' => 'general',
                'priority' => 'medium',
                'status' => 'open',
                'last_reply_by' => 'customer',
                'last_reply_at' => now(),
            ]);

            TicketMessage::create([
                'support_ticket_id' => $ticket->id,
                'sender_type' => 'customer',
                'sender_id' => $account->id,
                'message' => __('Started a live support chat.'),
                'is_internal_note' => false,
            ]);

            $this->notifyTicketStaff(
                $tenant,
                $ticket,
                __('New Live Chat') . ' #' . $ticket->ticket_number,
                $ticket->subject,
                'ticket_created',
                $account->customer?->name ?: ($account->login_identifier ?: __('Customer'))
            );

            try {
                $autoReply = app(\App\Services\Support\LiveChatAutoReplyService::class);
                $autoReply->handleNewLiveChat($tenant, $ticket, $account->customer);
                $autoReply->forwardNewTicketToWhatsApp($tenant, $ticket, $account->customer, __('Started a live support chat.'), true);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('LiveChat auto-reply welcome failed: ' . $e->getMessage());
            }
        }

        return redirect()->route('customer.portal.ticket', ['ticket' => $ticket->id]);
    }

    public function ticketMessages(Request $request, Tenant $tenant, SupportTicket $ticket)
    {
        abort_unless((int) $ticket->tenant_id === (int) $tenant->id && (int) $ticket->customer_id === (int) $this->account()->customer_id, 404);

        $afterId = max(0, (int) $request->query('after_id', 0));
        $messages = $ticket->publicMessages()
            ->with('attachments:id,ticket_message_id,file_name,file_size')
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->orderBy('id')
            ->get()
            ->map(fn (TicketMessage $msg): array => [
                'id' => $msg->id,
                'sender_type' => $msg->sender_type,
                'is_customer' => $msg->sender_type === 'customer',
                'message' => $msg->message,
                'time' => $msg->created_at?->format('d M, h:i A') ?? '',
                'attachments' => $msg->attachments->map(fn (TicketAttachment $att): array => [
                    'id' => $att->id,
                    'name' => $att->file_name,
                    'size' => $att->formatted_size,
                    'url' => route('customer.portal.ticket.attachment', ['ticket' => $ticket->id, 'attachment' => $att->id]),
                ])->values()->all(),
            ]);

        return response()->json([
            'status' => $ticket->status,
            'messages' => $messages,
        ]);
    }

    public function replyTicket(Request $request, Tenant $tenant, SupportTicket $ticket)
    {
        $account = $this->account();
        abort_unless((int) $ticket->tenant_id === (int) $tenant->id && (int) $ticket->customer_id === (int) $account->customer_id, 404);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $msg = TicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'sender_type' => 'customer',
            'sender_id' => $account->id,
            'message' => trim($data['message']),
            'is_internal_note' => false,
        ]);

        $ticket->update([
            'status' => $ticket->status === 'closed' ? 'open' : $ticket->status,
            'last_reply_by' => 'customer',
            'last_reply_at' => now(),
        ]);

        $this->notifyTicketStaff(
            $tenant,
            $ticket,
            __('Customer Reply') . ' #' . $ticket->ticket_number,
            Str::limit($msg->message, 120),
            'ticket_reply',
            $account->customer?->name ?: ($account->login_identifier ?: __('Customer'))
        );

        try {
            app(\App\Services\Support\LiveChatAutoReplyService::class)
                ->handleCustomerReply($tenant, $ticket, $msg->message, $account->customer);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('LiveChat auto-reply failed: ' . $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => [
                    'id' => $msg->id,
                    'sender_type' => $msg->sender_type,
                    'is_customer' => true,
                    'message' => $msg->message,
                    'time' => $msg->created_at?->format('d M, h:i A') ?? '',
                ],
            ]);
        }

        return back()->with('success', __('Reply sent.'));
    }

    private function notifyTicketStaff(
        Tenant $tenant,
        SupportTicket $ticket,
        string $title,
        string $message,
        string $type,
        string $senderName
    ): void {
        try {
            $customer = $ticket->customer()->with('reseller')->first();
            $resellerId = $customer?->reseller_id;
            $resellerEmail = trim((string) ($customer?->reseller?->email ?? ''));
            $recipients = User::query()
                ->where('tenant_id', $tenant->id)
                ->where(function ($q): void {
                    $q->whereNull('role')->orWhereNotIn('role', ['owner', 'super_admin']);
                })
                ->where(function ($query) use ($resellerId, $resellerEmail): void {
                    $query->whereNull('reseller_id')
                        ->where(function ($q): void {
                            $q->whereNull('role')->orWhere('role', 'not like', 'reseller_%');
                        });
                    if ($resellerId) {
                        $query->orWhere('reseller_id', $resellerId);
                    }
                    if ($resellerEmail !== '') {
                        $query->orWhere('email', $resellerEmail);
                    }
                })
                ->get();

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new TicketActivityNotification(
                    $ticket,
                    $title,
                    $message,
                    $type,
                    $senderName
                ));
            }
        } catch (\Throwable) {
            // Do not block ticket flow if notification fails.
        }
    }

    public function downloadAttachment(Tenant $tenant, SupportTicket $ticket, TicketAttachment $attachment)
    {
        abort_unless((int) $ticket->tenant_id === (int) $tenant->id && (int) $ticket->customer_id === (int) $this->account()->customer_id, 404);
        abort_unless((int) $attachment->ticket_id === (int) $ticket->id, 404);
        return $attachment->download();
    }
}
