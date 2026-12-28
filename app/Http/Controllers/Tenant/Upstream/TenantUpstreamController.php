<?php

namespace App\Http\Controllers\Tenant\Upstream;

use App\Http\Controllers\Controller;
use App\Models\TenantResellerBandwidth;
use App\Models\TenantRouter;
use App\Models\TenantUpstreamInvoice;
use App\Models\TenantUpstreamLink;
use App\Models\TenantUpstreamPayment;
use App\Models\TenantUpstreamProvider;
use App\Models\FinancialLedgerEntry;
use App\Services\Audit\FinancialAuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TenantUpstreamController extends Controller
{
    /**
     * Get the active tenant instance.
     */
    protected function getTenant()
    {
        $tenant = Auth::user()?->tenant;
        if (!$tenant) {
            abort(404, 'Tenant record not found.');
        }
        return $tenant;
    }

    /**
     * Display Upstream Providers & Carrier Accounting Dashboard.
     */
    public function index(Request $request): View
    {
        $tenant = $this->getTenant();

        $search = $request->input('search');
        $carrierType = $request->input('carrier_type');
        $routerId = $request->input('router_id');
        $status = $request->input('status');
        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $query = TenantUpstreamProvider::where('tenant_id', $tenant->id)
            ->with(['links.router', 'invoices', 'payments']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('bank_account_no', 'like', "%{$search}%");
            });
        }

        if ($carrierType) {
            $query->where('carrier_type', $carrierType);
        }

        if ($routerId) {
            $query->whereHas('links', function ($lq) use ($routerId) {
                $lq->where('router_id', $routerId);
            });
        }

        if ($status !== null && $status !== '') {
            $query->where('is_active', $status === '1' || $status === 'active');
        }

        $providers = $query->latest('id')->paginate($perPage)->withQueryString();

        // Routers for selection
        $routers = TenantRouter::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get(['id', 'name', 'ip_address']);

        // All active links for KPI calculation
        $allLinks = TenantUpstreamLink::where('tenant_id', $tenant->id)
            ->where('status', 'ACTIVE')
            ->get();

        $totalUpstreamMbps = (float) $allLinks->sum('total_mbps');
        $globalMbps = (float) $allLinks->sum('global_mbps');
        $peeringCacheMbps = (float) ($allLinks->sum('bdix_mbps') + $allLinks->sum('cdn_mbps') + $allLinks->sum('ggc_mbps') + $allLinks->sum('fna_mbps') + $allLinks->sum('other_mbps'));
        $monthlyCarrierCost = (float) $allLinks->sum('est_monthly_bill');

        $carrierTotalDue = (float) TenantUpstreamInvoice::where('tenant_id', $tenant->id)->sum('due_amount');

        // Wholesale Selling MRR to calculate gross margin
        $wholesaleSellingMrr = (float) TenantResellerBandwidth::where('tenant_id', $tenant->id)->sum('monthly_bill_amount');
        $grossMargin = $wholesaleSellingMrr - $monthlyCarrierCost;

        // Recent Invoices & Payments for drawers / quick tabs
        $recentInvoices = TenantUpstreamInvoice::where('tenant_id', $tenant->id)
            ->with(['provider', 'link'])
            ->latest('id')
            ->take(15)
            ->get();

        $recentPayments = TenantUpstreamPayment::where('tenant_id', $tenant->id)
            ->with(['provider', 'invoice'])
            ->latest('id')
            ->take(15)
            ->get();

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.upstream.index', compact(
            'tenant',
            'providers',
            'routers',
            'totalUpstreamMbps',
            'globalMbps',
            'peeringCacheMbps',
            'monthlyCarrierCost',
            'carrierTotalDue',
            'grossMargin',
            'recentInvoices',
            'recentPayments',
            'currencySymbol'
        ));
    }

    /**
     * Store a new Upstream Carrier Provider and optional initial link.
     */
    public function storeProvider(Request $request): RedirectResponse
    {
        $tenant = $this->getTenant();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'carrier_type' => 'nullable|string|max:100',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'bank_name' => 'nullable|string|max:255',
            'bank_account_no' => 'nullable|string|max:100',
            'bank_branch' => 'nullable|string|max:255',
            'routing_no' => 'nullable|string|max:50',
            'notes' => 'nullable|string',

            // Link details
            'router_id' => ['nullable', Rule::exists('tenant_routers', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id))],
            'link_name' => 'nullable|string|max:255',
            'interface_port' => 'nullable|string|max:100',
            'circuit_id' => 'nullable|string|max:100',
            'global_mbps' => 'nullable|numeric|min:0',
            'bdix_mbps' => 'nullable|numeric|min:0',
            'cdn_mbps' => 'nullable|numeric|min:0',
            'ggc_mbps' => 'nullable|numeric|min:0',
            'fna_mbps' => 'nullable|numeric|min:0',
            'other_mbps' => 'nullable|numeric|min:0',
            'global_rate' => 'nullable|numeric|min:0',
            'bdix_rate' => 'nullable|numeric|min:0',
            'cdn_rate' => 'nullable|numeric|min:0',
            'ggc_rate' => 'nullable|numeric|min:0',
            'fna_rate' => 'nullable|numeric|min:0',
            'other_rate' => 'nullable|numeric|min:0',
            'monthly_transmission_cost' => 'nullable|numeric|min:0',
        ]);

        $provider = DB::transaction(function () use ($tenant, $validated) {
            $provider = TenantUpstreamProvider::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['name'],
                'carrier_type' => $validated['carrier_type'] ?? 'Upstream Carrier',
                'contact_person' => $validated['contact_person'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'] ?? null,
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_account_no' => $validated['bank_account_no'] ?? null,
                'bank_branch' => $validated['bank_branch'] ?? null,
                'routing_no' => $validated['routing_no'] ?? null,
                'is_active' => true,
                'notes' => $validated['notes'] ?? null,
            ]);

            // Create Link if link info provided
            $linkName = $validated['link_name'] ?? ($validated['name'] . ' Main Delivery');
            $link = new TenantUpstreamLink([
                'tenant_id' => $tenant->id,
                'provider_id' => $provider->id,
                'router_id' => $validated['router_id'] ?? null,
                'link_name' => $linkName,
                'interface_port' => $validated['interface_port'] ?? null,
                'circuit_id' => $validated['circuit_id'] ?? null,
                'global_mbps' => (float) ($validated['global_mbps'] ?? 0),
                'bdix_mbps' => (float) ($validated['bdix_mbps'] ?? 0),
                'cdn_mbps' => (float) ($validated['cdn_mbps'] ?? 0),
                'ggc_mbps' => (float) ($validated['ggc_mbps'] ?? 0),
                'fna_mbps' => (float) ($validated['fna_mbps'] ?? 0),
                'other_mbps' => (float) ($validated['other_mbps'] ?? 0),
                'global_rate' => (float) ($validated['global_rate'] ?? 0),
                'bdix_rate' => (float) ($validated['bdix_rate'] ?? 0),
                'cdn_rate' => (float) ($validated['cdn_rate'] ?? 0),
                'ggc_rate' => (float) ($validated['ggc_rate'] ?? 0),
                'fna_rate' => (float) ($validated['fna_rate'] ?? 0),
                'other_rate' => (float) ($validated['other_rate'] ?? 0),
                'monthly_transmission_cost' => (float) ($validated['monthly_transmission_cost'] ?? 0),
                'status' => 'ACTIVE',
            ]);
            $link->recalculateTotals();
            $link->save();
            return $provider;
        });
        app(FinancialAuditService::class)->record($tenant, 'upstream_provider_created', 'Upstream provider created', ['provider_id' => $provider->id, 'provider_name' => $provider->name]);

        return back()->with('success', __("Upstream Carrier ':name' added successfully.", ['name' => $validated['name']]));
    }

    /**
     * Update an Upstream Carrier Provider and Link.
     */
    public function updateProvider(Request $request, $id): RedirectResponse
    {
        $tenant = $this->getTenant();
        $provider = TenantUpstreamProvider::where('tenant_id', $tenant->id)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'carrier_type' => 'nullable|string|max:100',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'bank_name' => 'nullable|string|max:255',
            'bank_account_no' => 'nullable|string|max:100',
            'bank_branch' => 'nullable|string|max:255',
            'routing_no' => 'nullable|string|max:50',
            'notes' => 'nullable|string',

            // Link updates
            'link_id' => ['nullable', Rule::exists('tenant_upstream_links', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id)->where('provider_id', $provider->id))],
            'router_id' => ['nullable', Rule::exists('tenant_routers', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id))],
            'link_name' => 'nullable|string|max:255',
            'interface_port' => 'nullable|string|max:100',
            'circuit_id' => 'nullable|string|max:100',
            'global_mbps' => 'nullable|numeric|min:0',
            'bdix_mbps' => 'nullable|numeric|min:0',
            'cdn_mbps' => 'nullable|numeric|min:0',
            'ggc_mbps' => 'nullable|numeric|min:0',
            'fna_mbps' => 'nullable|numeric|min:0',
            'other_mbps' => 'nullable|numeric|min:0',
            'global_rate' => 'nullable|numeric|min:0',
            'bdix_rate' => 'nullable|numeric|min:0',
            'cdn_rate' => 'nullable|numeric|min:0',
            'ggc_rate' => 'nullable|numeric|min:0',
            'fna_rate' => 'nullable|numeric|min:0',
            'other_rate' => 'nullable|numeric|min:0',
            'monthly_transmission_cost' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($tenant, $provider, $validated) {
            $provider->update([
                'name' => $validated['name'],
                'carrier_type' => $validated['carrier_type'] ?? $provider->carrier_type ?? 'Upstream Carrier',
                'contact_person' => $validated['contact_person'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'] ?? null,
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_account_no' => $validated['bank_account_no'] ?? null,
                'bank_branch' => $validated['bank_branch'] ?? null,
                'routing_no' => $validated['routing_no'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $link = null;
            if (!empty($validated['link_id'])) {
                $link = TenantUpstreamLink::where('tenant_id', $tenant->id)
                    ->where('provider_id', $provider->id)
                    ->find($validated['link_id']);
            }

            if (!$link) {
                $link = $provider->links()->first();
            }

            if (!$link) {
                $link = new TenantUpstreamLink([
                    'tenant_id' => $tenant->id,
                    'provider_id' => $provider->id,
                ]);
            }

            $link->router_id = $validated['router_id'] ?? $link->router_id;
            $link->link_name = $validated['link_name'] ?? ($link->link_name ?: ($validated['name'] . ' Main Delivery'));
            $link->interface_port = $validated['interface_port'] ?? $link->interface_port;
            $link->circuit_id = $validated['circuit_id'] ?? $link->circuit_id;
            $link->global_mbps = (float) ($validated['global_mbps'] ?? 0);
            $link->bdix_mbps = (float) ($validated['bdix_mbps'] ?? 0);
            $link->cdn_mbps = (float) ($validated['cdn_mbps'] ?? 0);
            $link->ggc_mbps = (float) ($validated['ggc_mbps'] ?? 0);
            $link->fna_mbps = (float) ($validated['fna_mbps'] ?? 0);
            $link->other_mbps = (float) ($validated['other_mbps'] ?? 0);
            $link->global_rate = (float) ($validated['global_rate'] ?? 0);
            $link->bdix_rate = (float) ($validated['bdix_rate'] ?? 0);
            $link->cdn_rate = (float) ($validated['cdn_rate'] ?? 0);
            $link->ggc_rate = (float) ($validated['ggc_rate'] ?? 0);
            $link->fna_rate = (float) ($validated['fna_rate'] ?? 0);
            $link->other_rate = (float) ($validated['other_rate'] ?? 0);
            $link->monthly_transmission_cost = (float) ($validated['monthly_transmission_cost'] ?? 0);
            $link->recalculateTotals();
            $link->save();
        });
        app(FinancialAuditService::class)->record($tenant, 'upstream_provider_updated', 'Upstream provider updated', ['provider_id' => $provider->id, 'provider_name' => $provider->name]);

        return back()->with('success', __("Upstream Carrier ':name' updated successfully.", ['name' => $provider->name]));
    }

    /**
     * Toggle Carrier Active/Inactive Status (AGENTS.md Rule 5 compliant).
     */
    public function toggleStatus(Request $request, $id)
    {
        $tenant = $this->getTenant();
        $provider = TenantUpstreamProvider::where('tenant_id', $tenant->id)->findOrFail($id);
        $provider->is_active = !$provider->is_active;
        $provider->save();

        $msg = $provider->is_active
            ? __("Carrier ':name' has been enabled successfully.", ['name' => $provider->name])
            : __("Carrier ':name' has been disabled successfully.", ['name' => $provider->name]);

        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json([
                'success' => true,
                'is_active' => $provider->is_active,
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Store a Carrier Monthly Bill / Invoice.
     */
    public function storeInvoice(Request $request): RedirectResponse
    {
        $tenant = $this->getTenant();

        $validated = $request->validate([
            'provider_id' => ['required', Rule::exists('tenant_upstream_providers', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id))],
            'link_id' => ['nullable', Rule::exists('tenant_upstream_links', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id))],
            'invoice_no' => 'required|string|max:100',
            'billing_month' => 'required|date',
            'bandwidth_cost' => 'required|numeric|min:0',
            'transmission_cost' => 'nullable|numeric|min:0',
            'vat_tax' => 'nullable|numeric|min:0',
            'other_charges' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $bwCost = (float) $validated['bandwidth_cost'];
        $transCost = (float) ($validated['transmission_cost'] ?? 0);
        $vatTax = (float) ($validated['vat_tax'] ?? 0);
        $other = (float) ($validated['other_charges'] ?? 0);

        $totalAmount = round($bwCost + $transCost + $vatTax + $other, 2);

        $invoice = DB::transaction(function () use ($tenant, $validated, $bwCost, $transCost, $vatTax, $other, $totalAmount) {
            TenantUpstreamProvider::where('tenant_id', $tenant->id)->whereKey($validated['provider_id'])->lockForUpdate()->firstOrFail();
            if (TenantUpstreamInvoice::where('tenant_id', $tenant->id)
                ->where('provider_id', $validated['provider_id'])
                ->whereDate('billing_month', $validated['billing_month'])->exists()) {
                abort(422, __('An invoice already exists for this provider and billing month.'));
            }
            if (TenantUpstreamInvoice::where('tenant_id', $tenant->id)->where('invoice_no', $validated['invoice_no'])->exists()) {
                abort(422, __('This invoice number is already in use.'));
            }
            return TenantUpstreamInvoice::create([
                'tenant_id' => $tenant->id, 'provider_id' => $validated['provider_id'], 'link_id' => $validated['link_id'] ?? null,
                'invoice_no' => $validated['invoice_no'], 'billing_month' => $validated['billing_month'],
                'bandwidth_cost' => $bwCost, 'transmission_cost' => $transCost, 'vat_tax' => $vatTax, 'other_charges' => $other,
                'total_amount' => $totalAmount, 'paid_amount' => 0, 'due_amount' => $totalAmount,
                'payment_status' => TenantUpstreamInvoice::STATUS_UNPAID, 'due_date' => $validated['due_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);
        });
        app(FinancialAuditService::class)->record($tenant, 'upstream_invoice_created', 'Upstream invoice created', ['invoice_id' => $invoice->id, 'invoice_no' => $invoice->invoice_no, 'amount' => $invoice->total_amount, 'provider_id' => $invoice->provider_id]);

        return back()->with('success', __("Carrier Bill ':no' recorded successfully.", ['no' => $validated['invoice_no']]));
    }

    /**
     * Record a Payment Disbursement to Upstream Carrier.
     */
    public function storePayment(Request $request): RedirectResponse
    {
        $tenant = $this->getTenant();

        $validated = $request->validate([
            'provider_id' => ['required', Rule::exists('tenant_upstream_providers', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id))],
            'invoice_id' => ['required', Rule::exists('tenant_upstream_invoices', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id))],
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|string|in:BANK_TRANSFER,CHEQUE,RTGS,CASH,OTHER',
            'bank_name' => 'nullable|string|max:255',
            'cheque_no' => 'nullable|string|max:100',
            'transaction_ref' => 'nullable|string|max:100',
            'paid_at' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $paymentAmount = (float) $validated['amount'];

        $payment = DB::transaction(function () use ($tenant, $validated, $paymentAmount) {
            $paymentTable = (new TenantUpstreamPayment())->getTable();
            $hasVoucher = Schema::hasColumn($paymentTable, 'voucher_no');
            $hasPaidAt = Schema::hasColumn($paymentTable, 'paid_at');
            $provider = TenantUpstreamProvider::where('tenant_id', $tenant->id)->whereKey($validated['provider_id'])->lockForUpdate()->firstOrFail();
            $invoice = TenantUpstreamInvoice::where('tenant_id', $tenant->id)->whereKey($validated['invoice_id'])->lockForUpdate()->firstOrFail();
            if ((int) $invoice->provider_id !== (int) $provider->id) {
                abort(422, __('The selected invoice does not belong to the selected provider.'));
            }
            if (! $invoice->isPayable()) {
                abort(422, __('This invoice is already paid, cancelled, or has no outstanding due.'));
            }
            if ($paymentAmount > (float) $invoice->due_amount) {
                abort(422, __('Payment amount cannot exceed the outstanding due amount.'));
            }
            // Generate collision-proof Voucher Number: UPV-YYYYMM-001 (checks both payments & ledger)
            $monthPrefix = date('Ym', strtotime($validated['paid_at']));
            $voucherColumn = $hasVoucher ? 'voucher_no' : 'reference_no';
            $maxSeq = 0;
            $existingPaymentVouchers = TenantUpstreamPayment::where('tenant_id', $tenant->id)
                ->where($voucherColumn, 'like', "UPV-{$monthPrefix}-%")
                ->lockForUpdate()
                ->pluck($voucherColumn);
            foreach ($existingPaymentVouchers as $v) {
                if (preg_match('/-(\d+)$/', (string) $v, $m)) {
                    $maxSeq = max($maxSeq, (int) $m[1]);
                }
            }
            $existingLedgerRefs = FinancialLedgerEntry::where('entry_type', 'upstream_payment')
                ->where('reference', 'like', "UPSTREAM-UPV-{$monthPrefix}-%")
                ->lockForUpdate()
                ->pluck('reference');
            foreach ($existingLedgerRefs as $ref) {
                if (preg_match('/-(\d+)$/', (string) $ref, $m)) {
                    $maxSeq = max($maxSeq, (int) $m[1]);
                }
            }
            $voucherNo = sprintf("UPV-%s-%03d", $monthPrefix, $maxSeq + 1);

            $paymentAttributes = [
                'tenant_id' => $tenant->id,
                'provider_id' => $validated['provider_id'],
                'invoice_id' => $validated['invoice_id'] ?? null,
                'amount' => $paymentAmount,
                'payment_method' => $validated['payment_method'],
                'created_by' => Auth::id(),
                'notes' => $validated['notes'] ?? null,
            ];
            $paymentAttributes[$voucherColumn] = $voucherNo;
            if (Schema::hasColumn($paymentTable, 'bank_name')) $paymentAttributes['bank_name'] = $validated['bank_name'] ?? null;
            if (Schema::hasColumn($paymentTable, 'cheque_no')) $paymentAttributes['cheque_no'] = $validated['cheque_no'] ?? null;
            $paymentAttributes[Schema::hasColumn($paymentTable, 'transaction_ref') ? 'transaction_ref' : 'reference_no'] = $validated['transaction_ref'] ?? null;
            $paymentAttributes[$hasPaidAt ? 'paid_at' : 'payment_date'] = $validated['paid_at'];
            $payment = TenantUpstreamPayment::create($paymentAttributes);

            $invoiceTable = (new TenantUpstreamInvoice())->getTable();
            $invoice->paid_amount = round((float) $invoice->paid_amount + $paymentAmount, 2);
            $invoice->due_amount = round((float) $invoice->total_amount - (float) $invoice->paid_amount, 2);
            $invoiceStatus = $invoice->due_amount <= 0 ? TenantUpstreamInvoice::STATUS_PAID : TenantUpstreamInvoice::STATUS_PARTIAL;
            $invoice->{Schema::hasColumn($invoiceTable, 'payment_status') ? 'payment_status' : 'status'} = Schema::hasColumn($invoiceTable, 'payment_status') ? $invoiceStatus : strtolower($invoiceStatus);
            if (Schema::hasColumn($invoiceTable, 'paid_at') && $invoiceStatus === TenantUpstreamInvoice::STATUS_PAID) $invoice->paid_at = now();
            $invoice->save();
            FinancialLedgerEntry::create(['tenant_id' => $tenant->id, 'entry_type' => 'upstream_payment', 'amount' => $paymentAmount, 'currency' => $tenant->currency ?? 'BDT', 'reference' => 'UPSTREAM-'.$voucherNo, 'created_by' => Auth::id(), 'metadata' => ['payment_id' => $payment->id, 'invoice_id' => $invoice->id, 'provider_id' => $provider->id, 'invoice_no' => $invoice->invoice_no]]);
            return $payment;
        });
        app(FinancialAuditService::class)->record($tenant, 'upstream_payment_recorded', 'Upstream payment recorded', ['payment_id' => $payment->id, 'voucher_no' => $payment->voucher_no ?: $payment->reference_no, 'invoice_id' => $payment->invoice_id, 'amount' => $payment->amount]);

        return back()->with('success', __('Payment voucher generated & recorded successfully.'));
    }

    /**
     * Printable Bank Payment Voucher.
     */
    public function voucher(Request $request, $id): View
    {
        $tenant = $this->getTenant();
        $payment = TenantUpstreamPayment::where('tenant_id', $tenant->id)
            ->with(['provider', 'invoice', 'creator'])
            ->findOrFail($id);

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.upstream.voucher', compact('tenant', 'payment', 'currencySymbol'));
    }

    /**
     * Delete an Upstream Carrier Provider.
     */
    public function destroyProvider(Request $request, $id)
    {
        $tenant = $this->getTenant();
        $provider = TenantUpstreamProvider::where('tenant_id', $tenant->id)->findOrFail($id);

        $invoicesCount = $provider->invoices()->count();
        if ($invoicesCount > 0) {
            $msg = __("Cannot delete carrier ':name' because it has :count billing invoices recorded.", [
                'name' => $provider->name,
                'count' => $invoicesCount,
            ]);
            if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $providerName = $provider->name;
        $provider->delete();

        $msg = __("Carrier ':name' deleted successfully.", ['name' => $providerName]);
        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Display Carrier Monthly Invoices / Bills list.
     */
    public function invoices(Request $request): View
    {
        $tenant = $this->getTenant();

        $search = $request->input('search');
        $providerId = $request->input('provider_id');
        $status = $request->input('status');
        $billingMonth = $request->input('billing_month');
        $dueOnly = $request->boolean('due_only');
        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $query = TenantUpstreamInvoice::where('tenant_id', $tenant->id)
            ->with(['provider', 'link', 'payments']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhereHas('provider', function ($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($providerId) {
            $query->where('provider_id', $providerId);
        }

        if ($status) {
            $query->where('payment_status', strtoupper($status));
        }

        if ($billingMonth) {
            $query->where('billing_month', 'like', "{$billingMonth}%");
        }

        if ($dueOnly) {
            $query->where('due_amount', '>', 0);
        }

        $invoices = $query->latest('id')->paginate($perPage)->withQueryString();

        // Providers list with links for filtering, modal and auto-calculating upstream bandwidth
        $providers = TenantUpstreamProvider::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->with(['links.router'])
            ->get();

        // 6 KPI Metrics
        $allInvoices = TenantUpstreamInvoice::where('tenant_id', $tenant->id)->get();
        $totalInvoicesCount = $allInvoices->count();
        $totalBilledAmount = (float) $allInvoices->sum('total_amount');
        $totalPaidAmount = (float) $allInvoices->sum('paid_amount');
        $totalDueBalance = (float) $allInvoices->sum('due_amount');
        $paidInvoicesCount = $allInvoices->where('payment_status', 'PAID')->count();
        $unpaidInvoicesCount = $allInvoices->whereIn('payment_status', ['UNPAID', 'PARTIAL'])->count();

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.upstream.invoices', compact(
            'tenant',
            'invoices',
            'providers',
            'totalInvoicesCount',
            'totalBilledAmount',
            'totalPaidAmount',
            'totalDueBalance',
            'paidInvoicesCount',
            'unpaidInvoicesCount',
            'currencySymbol'
        ));
    }

    /**
     * Delete an Upstream Carrier Invoice.
     */
    public function destroyInvoice(Request $request, $id)
    {
        $tenant = $this->getTenant();
        $invoice = TenantUpstreamInvoice::where('tenant_id', $tenant->id)->findOrFail($id);

        if ($invoice->payments()->exists() || (float) $invoice->paid_amount > 0) {
            $errMsg = __('Invoices with payments cannot be deleted. Reverse the payment first.');
            if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
                return response()->json(['success' => false, 'message' => $errMsg], 422);
            }
            return back()->with('error', $errMsg);
        }
        $invoiceNo = $invoice->invoice_no;
        $invoice->delete();
        app(FinancialAuditService::class)->record($tenant, 'upstream_invoice_deleted', 'Upstream invoice deleted', ['invoice_id' => $id, 'invoice_no' => $invoiceNo]);

        $msg = __("Carrier Bill ':no' deleted successfully.", ['no' => $invoiceNo]);
        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Display Payment Vouchers and Disbursements list.
     */
    public function payments(Request $request): View
    {
        $tenant = $this->getTenant();

        // Support installations that still have the original upstream schema
        // until the compatibility migration has completed.
        $paymentTable = (new TenantUpstreamPayment())->getTable();
        $voucherColumn = Schema::hasColumn($paymentTable, 'voucher_no') ? 'voucher_no' : 'reference_no';
        $paidAtColumn = Schema::hasColumn($paymentTable, 'paid_at') ? 'paid_at' : 'payment_date';
        $bankColumn = Schema::hasColumn($paymentTable, 'bank_name') ? 'bank_name' : null;
        $chequeColumn = Schema::hasColumn($paymentTable, 'cheque_no') ? 'cheque_no' : null;
        $referenceColumn = Schema::hasColumn($paymentTable, 'transaction_ref') ? 'transaction_ref' : 'reference_no';

        $search = $request->input('search');
        $providerId = $request->input('provider_id');
        $method = $request->input('payment_method');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $query = TenantUpstreamPayment::query()
            ->select('*')
            ->addSelect(DB::raw("{$voucherColumn} as voucher_no"))
            ->addSelect(DB::raw("{$paidAtColumn} as paid_at"))
            ->when($bankColumn, fn ($q) => $q->addSelect(DB::raw("{$bankColumn} as bank_name")))
            ->when($chequeColumn, fn ($q) => $q->addSelect(DB::raw("{$chequeColumn} as cheque_no")))
            ->addSelect(DB::raw("{$referenceColumn} as transaction_ref"))
            ->where('tenant_id', $tenant->id)
            ->with(['provider', 'invoice', 'creator']);

        if ($search) {
            $query->where(function ($q) use ($search, $voucherColumn, $chequeColumn, $bankColumn, $referenceColumn) {
                $q->where($voucherColumn, 'like', "%{$search}%")
                  ->when($chequeColumn, fn ($query) => $query->orWhere($chequeColumn, 'like', "%{$search}%"))
                  ->when($bankColumn, fn ($query) => $query->orWhere($bankColumn, 'like', "%{$search}%"))
                  ->orWhere($referenceColumn, 'like', "%{$search}%")
                  ->orWhereHas('provider', function ($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($providerId) {
            $query->where('provider_id', $providerId);
        }

        if ($method) {
            $query->where('payment_method', $method);
        }

        if ($startDate) {
            $query->whereDate($paidAtColumn, '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate($paidAtColumn, '<=', $endDate);
        }

        $payments = $query->latest('id')->paginate($perPage)->withQueryString();

        $providers = TenantUpstreamProvider::where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get(['id', 'name', 'carrier_type']);

        $payableInvoices = TenantUpstreamInvoice::where('tenant_id', $tenant->id)
            ->where('due_amount', '>', 0)
            ->whereNotIn('payment_status', ['PAID', 'CANCELLED', 'paid', 'cancelled'])
            ->orderByDesc('billing_month')
            ->orderByDesc('id')
            ->get(['id', 'provider_id', 'invoice_no', 'billing_month', 'total_amount', 'due_amount', 'payment_status']);

        // 6 KPI Metrics
        $allPayments = TenantUpstreamPayment::where('tenant_id', $tenant->id)->get();
        $totalDisbursed = (float) $allPayments->sum('amount');
        $totalVouchersCount = $allPayments->count();
        $bankTransferTotal = (float) $allPayments->where('payment_method', 'BANK_TRANSFER')->sum('amount');
        $chequeRtgsTotal = (float) $allPayments->whereIn('payment_method', ['CHEQUE', 'RTGS'])->sum('amount');
        $cashTotal = (float) $allPayments->where('payment_method', 'CASH')->sum('amount');
        $thisMonthTotal = (float) $allPayments->filter(fn ($payment) => ($payment->{$paidAtColumn} ?? null) && $payment->{$paidAtColumn} >= now()->startOfMonth())->sum('amount');

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.upstream.payments', compact(
            'tenant',
            'payments',
            'providers',
            'payableInvoices',
            'totalDisbursed',
            'totalVouchersCount',
            'bankTransferTotal',
            'chequeRtgsTotal',
            'cashTotal',
            'thisMonthTotal',
            'currencySymbol'
        ));
    }

    /**
     * Update an existing Upstream Payment Voucher (ISP Admin / Owner ONLY).
     */
    public function updatePayment(Request $request, int $id): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user && ($user->isIspAdmin() || $user->isOwner()), 403, __('Only ISP Admin can edit upstream payments.'));

        $tenant = $this->getTenant();

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string|in:BANK_TRANSFER,CHEQUE,RTGS,CASH,OTHER',
            'bank_name' => 'nullable|string|max:255',
            'cheque_no' => 'nullable|string|max:100',
            'transaction_ref' => 'nullable|string|max:100',
            'paid_at' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $newAmount = round((float) $validated['amount'], 2);

        DB::transaction(function () use ($tenant, $id, $validated, $newAmount): void {
            $paymentTable = (new TenantUpstreamPayment())->getTable();
            $invoiceTable = (new TenantUpstreamInvoice())->getTable();
            $hasPaidAt = Schema::hasColumn($paymentTable, 'paid_at');
            $voucherColumn = Schema::hasColumn($paymentTable, 'voucher_no') ? 'voucher_no' : 'reference_no';

            $payment = TenantUpstreamPayment::where('tenant_id', $tenant->id)->lockForUpdate()->findOrFail($id);
            $oldAmount = round((float) $payment->amount, 2);
            $oldMethod = $payment->payment_method;
            $voucherNo = $payment->{$voucherColumn};

            if ($payment->invoice_id) {
                $invoice = TenantUpstreamInvoice::where('tenant_id', $tenant->id)->whereKey($payment->invoice_id)->lockForUpdate()->first();
                if ($invoice) {
                    $maxAllowed = round((float) $invoice->due_amount + $oldAmount, 2);
                    if ($newAmount > $maxAllowed) {
                        abort(422, __('Payment amount cannot exceed the invoice total due (:max).', ['max' => number_format($maxAllowed, 2)]));
                    }

                    $updatedPaid = round(max(0, (float) $invoice->paid_amount - $oldAmount + $newAmount), 2);
                    $updatedDue = round(max(0, (float) $invoice->total_amount - $updatedPaid), 2);
                    $newStatus = $updatedDue <= 0.009
                        ? TenantUpstreamInvoice::STATUS_PAID
                        : ($updatedPaid > 0 ? TenantUpstreamInvoice::STATUS_PARTIAL : TenantUpstreamInvoice::STATUS_UNPAID);

                    $invoice->paid_amount = $updatedPaid;
                    $invoice->due_amount = $updatedDue;
                    $invoice->{Schema::hasColumn($invoiceTable, 'payment_status') ? 'payment_status' : 'status'} = Schema::hasColumn($invoiceTable, 'payment_status') ? $newStatus : strtolower($newStatus);
                    $invoice->save();
                }
            }

            $updates = [
                'amount' => $newAmount,
                'payment_method' => $validated['payment_method'],
                'notes' => $validated['notes'] ?? null,
            ];
            if (Schema::hasColumn($paymentTable, 'bank_name')) $updates['bank_name'] = $validated['bank_name'] ?? null;
            if (Schema::hasColumn($paymentTable, 'cheque_no')) $updates['cheque_no'] = $validated['cheque_no'] ?? null;
            if (Schema::hasColumn($paymentTable, 'transaction_ref')) $updates['transaction_ref'] = $validated['transaction_ref'] ?? null;
            $updates[$hasPaidAt ? 'paid_at' : 'payment_date'] = $validated['paid_at'];
            $payment->update($updates);

            if ($voucherNo) {
                FinancialLedgerEntry::where('tenant_id', $tenant->id)
                    ->where('entry_type', 'upstream_payment')
                    ->where('reference', 'UPSTREAM-' . $voucherNo)
                    ->update(['amount' => $newAmount]);
            }

            app(FinancialAuditService::class)->record(
                $tenant,
                'upstream_payment_updated',
                'Upstream payment updated by admin',
                [
                    'payment_id' => $payment->id,
                    'voucher_no' => $voucherNo,
                    'old_amount' => $oldAmount,
                    'new_amount' => $newAmount,
                    'old_method' => $oldMethod,
                    'new_method' => $validated['payment_method'],
                ]
            );
        });

        return back()->with('success', __('Payment voucher updated successfully.'));
    }

    /**
     * Delete a Payment Voucher.
     */
    public function destroyPayment(Request $request, $id)
    {
        return back()->with('error', __('Payments cannot be deleted. Use the reversal flow to preserve the audit trail.'));
    }

    /**
     * Reverse a payment while preserving the original financial audit trail.
     */
    public function reversePayment(Request $request, $id)
    {
        $tenant = $this->getTenant();
        $payment = TenantUpstreamPayment::where('tenant_id', $tenant->id)->findOrFail($id);

        $voucherNo = $payment->voucher_no;
        $amount = (float) $payment->amount;
        $invoiceId = $payment->invoice_id;

        DB::transaction(function () use ($tenant, $payment, $amount, $invoiceId) {
            if ($invoiceId) {
                $invoice = TenantUpstreamInvoice::where('tenant_id', $tenant->id)->lockForUpdate()->find($invoiceId);
                if ($invoice) {
                    $invoice->paid_amount = max(0, (float) $invoice->paid_amount - $amount);
                    $invoice->due_amount = max(0, (float) $invoice->total_amount - (float) $invoice->paid_amount);
                    if ($invoice->paid_amount <= 0) {
                        $invoice->payment_status = TenantUpstreamInvoice::STATUS_UNPAID;
                    } elseif ($invoice->due_amount > 0) {
                        $invoice->payment_status = TenantUpstreamInvoice::STATUS_PARTIAL;
                    }
                    $invoice->save();
                }
            }
            $payment->update(['notes' => trim(($payment->notes ? $payment->notes.' ' : '').'[REVERSED '.now()->toDateTimeString().']')]);
            FinancialLedgerEntry::where('entry_type', 'upstream_payment')->where('reference', 'UPSTREAM-'.$payment->voucher_no)->update(['metadata->reversed' => true]);
        });
        app(FinancialAuditService::class)->record($tenant, 'upstream_payment_reversed', 'Upstream payment reversed', ['payment_id' => $payment->id, 'voucher_no' => $voucherNo, 'invoice_id' => $invoiceId, 'amount' => $amount]);

        $msg = __("Payment Voucher ':no' reversed and invoice adjusted.", ['no' => $voucherNo]);
        if ($request->wantsJson() || $request->ajax() || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }
}
