<?php

namespace App\Http\Controllers\Tenant\Finance;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesActiveTenant;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantCustomerInvoice;
use App\Models\TenantCustomerPayment;
use App\Models\TenantInternetPackage;
use App\Models\TenantReseller;
use App\Models\TenantRouter;
use App\Models\TenantActivityLog;
use App\Models\TenantAutomationSetting;
use App\Models\AutomationLog;
use App\Models\TenantCoverageZone;
use App\Models\User;
use App\Services\Billing\CustomerPaymentPolicy;
use App\Services\Network\MikrotikApiService;
use App\Services\Network\RadiusService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantCustomerInvoiceController extends Controller
{
    use ResolvesActiveTenant;

    /**
     * Display listing of Customer Invoices & Bills
     */
    public function index(Request $request): View
    {
        $tenant = $this->getTenant();
        $user = Auth::user();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $userResellerId = $user?->reseller_id;

        $allResellers = ($isResellerUser || ($user && $user->isCollector()))
            ? collect()
            : TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get();
        $allPackages = TenantInternetPackage::where('tenant_id', $tenant->id)->where('is_active', true)->orderBy('name')->get();

        // Customer selection query for manual invoice modal (Select2 formatted)
        $custSelectQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->with('package:id,name,package_name')
            ->orderBy('name');
        if ($isResellerUser) {
            $custSelectQuery->where('reseller_id', $userResellerId);
        }
        if ($user && $user->isCollector()) {
            $zoneIds = TenantCoverageZone::where('tenant_id', $tenant->id)
                ->when($isResellerUser, fn ($q) => $q->where('reseller_id', $userResellerId))
                ->where('staff_id', $user->id)
                ->pluck('id');
            $zoneNames = TenantCoverageZone::where('tenant_id', $tenant->id)
                ->when($isResellerUser, fn ($q) => $q->where('reseller_id', $userResellerId))
                ->where('staff_id', $user->id)
                ->pluck('name');
            $custSelectQuery->where(function ($scope) use ($user, $zoneIds, $zoneNames) {
                $scope->where('assigned_collector_id', $user->id);
                if ($zoneIds->isNotEmpty()) $scope->orWhereIn('zone_id', $zoneIds);
                if ($zoneNames->isNotEmpty()) $scope->orWhereIn('zone', $zoneNames);
            });
        }
        $allCustomers = $custSelectQuery->get(['id', 'customer_id', 'name', 'username', 'phone', 'monthly_bill', 'package_id', 'package_name', 'reseller_id', 'zone'])
            ->map(function ($c) {
                return [
                    'id' => $c->id,
                    'customer_id' => $c->customer_id ?: 'SO' . (1000 + $c->id),
                    'name' => $c->name,
                    'username' => $c->username ?: '--',
                    'phone' => $c->phone ?: '--',
                    'monthly_bill' => (float) ($c->monthly_bill ?: 0),
                    'package_name' => $c->package?->name ?: ($c->package_name ?: '10Mbps'),
                    'zone' => $c->zone ?: '--',
                ];
            });

        $statusFilter = (string) $request->input('status', 'all');
        $canViewAllCollected = $this->canViewAllCollectedInvoices($user);

        // Base Query
        $query = TenantCustomerInvoice::where('tenant_id', $tenant->id)
            ->with([
                'customer.zone',
                'customer.coverageZone',
                'customer.collector',
                'reseller',
                'package',
                'creator',
                'payments' => function ($pq) use ($user, $canViewAllCollected, $statusFilter): void {
                    if ($user && !$canViewAllCollected && $statusFilter === 'paid') {
                        $pq->where('collected_by', $user->id);
                    }
                    $pq->with('collector');
                },
            ]);

        $this->applyActorInvoiceScope($query, $user, (int) $tenant->id, $statusFilter);

        // 1. Reseller Scoping
        if ($isResellerUser) {
            $selectedResellerId = (string) $userResellerId;
        } else {
            $selectedResellerId = $request->input('reseller_id', 'all');
            if ($selectedResellerId === 'isp') {
                $query->whereNull('reseller_id');
            } elseif (!empty($selectedResellerId) && $selectedResellerId !== 'all') {
                $query->where('reseller_id', (int) $selectedResellerId);
            }
        }

        // 1b. Collector / Collected By Filter (only Admins & Managers may filter across other collectors)
        $collectorFilter = $canViewAllCollected ? $request->input('collector_id', 'all') : 'all';
        if ($canViewAllCollected && !empty($collectorFilter) && $collectorFilter !== 'all') {
            $query->where(function ($q) use ($collectorFilter) {
                $q->where('created_by', (int) $collectorFilter)
                  ->orWhereHas('payments', function ($pq) use ($collectorFilter) {
                      $pq->where('collected_by', (int) $collectorFilter);
                  })
                  ->orWhereHas('customer', function ($cq) use ($collectorFilter) {
                      $cq->where('assigned_collector_id', (int) $collectorFilter);
                  });
            });
        }

        // 2. Period & Date Range Filter (Day-to-day resolution)
        $period = $request->input('period', '');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $selectedMonth = $request->input('month', 'all');

        if (!empty($period) && $period !== 'custom' && $period !== 'all') {
            switch ($period) {
                case 'today':
                    $dateFrom = Carbon::today()->toDateString();
                    $dateTo = Carbon::today()->toDateString();
                    break;
                case 'yesterday':
                    $dateFrom = Carbon::yesterday()->toDateString();
                    $dateTo = Carbon::yesterday()->toDateString();
                    break;
                case 'this_week':
                    $dateFrom = Carbon::now()->startOfWeek()->toDateString();
                    $dateTo = Carbon::now()->endOfWeek()->toDateString();
                    break;
                case 'this_month':
                    $dateFrom = Carbon::now()->startOfMonth()->toDateString();
                    $dateTo = Carbon::now()->endOfMonth()->toDateString();
                    break;
                case 'last_month':
                    $dateFrom = Carbon::now()->subMonth()->startOfMonth()->toDateString();
                    $dateTo = Carbon::now()->subMonth()->endOfMonth()->toDateString();
                    break;
            }
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }
        if (!empty($selectedMonth) && $selectedMonth !== 'all') {
            $query->where('billing_month', $selectedMonth);
        }

        // 3. Package Plan Filter
        $selectedPackageId = $request->input('package_id', 'all');
        if (!empty($selectedPackageId) && $selectedPackageId !== 'all') {
            $query->where('package_id', (int) $selectedPackageId);
        }

        // 4. Search Filter (applied before KPI aggregation so KPI cards reflect searched scope)
        $search = trim($request->input('search', ''));
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                  ->orWhere('package_name', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('username', 'like', "%{$search}%")
                         ->orWhere('customer_id', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%")
                         ->orWhere('father_name', 'like', "%{$search}%")
                         ->orWhere('address', 'like', "%{$search}%");
                  })
                  ->orWhereHas('reseller', function ($rq) use ($search) {
                      $rq->where('name', 'like', "%{$search}%")
                         ->orWhere('code', 'like', "%{$search}%");
                  });
            });
        }

        // 5. Status Filter for Table Listing & KPI Scope
        if ($statusFilter === 'due') {
            $query->where(function ($q) {
                $q->whereIn('status', ['unpaid', 'partially_paid', 'overdue', 'partial', 'due'])
                  ->orWhere('due_amount', '>', 0);
            })->where('status', '!=', 'cancelled');
        } elseif ($statusFilter === 'paid') {
            $query->where('status', 'paid');
        } elseif ($statusFilter === 'unpaid') {
            $query->where('status', 'unpaid');
        } elseif ($statusFilter === 'partially_paid') {
            $query->where('status', 'partially_paid');
        } elseif ($statusFilter === 'overdue') {
            $query->where(function($q) {
                $q->where('status', 'overdue')
                  ->orWhere(function($sub) {
                      $sub->whereIn('status', ['unpaid', 'partially_paid'])
                          ->whereNotNull('due_date')
                          ->where('due_date', '<', Carbon::today());
                  });
            });
        } elseif ($statusFilter === 'cancelled') {
            $query->where('status', 'cancelled');
        }

        // 6. Compute 6 KPI Stats from exact filtered query BEFORE paginate() mutates LIMIT/OFFSET
        $kpiRow = (clone $query)->setEagerLoads([])->selectRaw("
            COUNT(*) as total_count,
            COALESCE(SUM(total_payable), 0) as total_billed,
            COALESCE(SUM(paid_amount), 0) as total_paid,
            COALESCE(SUM(CASE WHEN status != 'cancelled' AND (status IN ('unpaid', 'partially_paid', 'overdue', 'partial', 'due') OR due_amount > 0) THEN due_amount ELSE 0 END), 0) as total_due,
            COALESCE(SUM(CASE WHEN status != 'cancelled' AND (status IN ('unpaid', 'partially_paid', 'overdue', 'partial', 'due') OR due_amount > 0) THEN 1 ELSE 0 END), 0) as unpaid_count
        ")->first();

        $totalInvoicesCount = (int) ($kpiRow->total_count ?? 0);
        $totalBilledAmount = (float) ($kpiRow->total_billed ?? 0);
        $totalPaidAmount = (float) ($kpiRow->total_paid ?? 0);
        $totalDueAmount = (float) ($kpiRow->total_due ?? 0);
        $unpaidOverdueCount = (int) ($kpiRow->unpaid_count ?? 0);
        $collectionRate = $totalBilledAmount > 0 ? round(($totalPaidAmount / $totalBilledAmount) * 100, 1) : 0.0;

        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, [10, 15, 20, 30, 50, 100, 250, 500])) {
            $perPage = 20;
        }

        $invoices = $query->orderByDesc('id')->paginate($perPage)->withQueryString();

        // Distinct available billing months for filter dropdown
        $availableMonths = TenantCustomerInvoice::where('tenant_id', $tenant->id)
            ->distinct()
            ->orderByDesc('billing_month')
            ->pluck('billing_month')
            ->toArray();

        $currentMonth = Carbon::now()->format('Y-m');
        if (!in_array($currentMonth, $availableMonths)) {
            array_unshift($availableMonths, $currentMonth);
        }

        // Field Collectors List for Filter (only Admins & Managers)
        $allCollectors = $canViewAllCollected
            ? User::where('tenant_id', $tenant->id)
                ->when($isResellerUser && !empty($userResellerId), fn ($q) => $q->where('reseller_id', (int) $userResellerId))
                ->where(function ($q) {
                    $q->whereIn('role', ['isp_collector', 'collector', 'reseller_collector'])
                      ->orWhere('role', 'like', '%collector%');
                })
                ->orderBy('name')
                ->get()
            : collect();

        $currencySymbol = $tenant->currency_symbol ?? '৳';

        // Check if there are any uninvoiced subscribers in the catch-up queue
        $catchupSettings = TenantAutomationSetting::firstOrCreate(['tenant_id' => $tenant->id]);
        $catchupLeadDays = (int) ($catchupSettings->billing_generation_day ?: 3);
        $catchupTargetDate = Carbon::today()->addDays($catchupLeadDays);

        $uninvoicedQueueQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->whereIn('status', ['active', 'due', 'suspended', 'expired'])
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', $catchupTargetDate)
            ->whereNotExists(function ($sub) use ($tenant) {
                $sub->select(DB::raw(1))
                    ->from('tenant_customer_invoices')
                    ->whereColumn('tenant_customer_invoices.customer_id', 'tenant_customers.id')
                    ->where('tenant_customer_invoices.tenant_id', $tenant->id)
                    ->where(function ($q) {
                        $monthExpr = DB::connection()->getDriverName() === 'sqlite'
                            ? "strftime('%Y-%m', tenant_customers.expiry_date)"
                            : "DATE_FORMAT(tenant_customers.expiry_date, '%Y-%m')";
                        $q->whereRaw("tenant_customer_invoices.billing_month = {$monthExpr}")
                          ->orWhereRaw("DATE(tenant_customer_invoices.due_date) = DATE(tenant_customers.expiry_date)");
                    });
            });

        if ($isResellerUser) {
            $uninvoicedQueueQuery->where('reseller_id', $userResellerId);
        }
        $uninvoicedQueueCount = $uninvoicedQueueQuery->count();

        return view('tenant.finance.invoices', compact(
            'tenant',
            'invoices',
            'allCustomers',
            'allResellers',
            'allPackages',
            'allCollectors',
            'collectorFilter',
            'availableMonths',
            'selectedMonth',
            'selectedResellerId',
            'selectedPackageId',
            'statusFilter',
            'period',
            'dateFrom',
            'dateTo',
            'search',
            'perPage',
            'currencySymbol',
            'isResellerUser',
            'userResellerId',
            'totalInvoicesCount',
            'totalBilledAmount',
            'totalPaidAmount',
            'totalDueAmount',
            'unpaidOverdueCount',
            'collectionRate',
            'uninvoicedQueueCount'
        ));
    }

    /**
     * Batch Automated Monthly Bill Generation
     */
    public function generateMonthlyInvoices(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $user = Auth::user();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $userResellerId = $user?->reseller_id;

        $validated = $request->validate([
            'billing_month' => 'required|string|regex:/^\d{4}-\d{2}$/',
            'due_date' => 'required|date',
            'reseller_id' => 'nullable|string',
        ]);

        $billingMonth = $validated['billing_month'];
        $dueDate = Carbon::parse($validated['due_date']);
        $issueDate = Carbon::parse($billingMonth . '-01');

        $scopeResellerId = $isResellerUser ? $userResellerId : $request->input('reseller_id');

        $customersQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->whereIn('status', ['active', 'due', 'suspended', 'expired']);

        if ($scopeResellerId === 'isp') {
            $customersQuery->whereNull('reseller_id');
        } elseif (!empty($scopeResellerId) && $scopeResellerId !== 'all') {
            $customersQuery->where('reseller_id', (int)$scopeResellerId);
        }

        $customers = $customersQuery->get();
        $generatedCount = 0;
        $skippedCount = 0;

        foreach ($customers as $cust) {
            // Check if invoice for this customer & billing month already exists
            $exists = TenantCustomerInvoice::where('tenant_id', $tenant->id)
                ->where('customer_id', $cust->id)
                ->where('billing_month', $billingMonth)
                ->exists();

            if ($exists) {
                $skippedCount++;
                continue;
            }

            $monthlyBill = (float) ($cust->monthly_bill ?: ($cust->package?->price ?? 0.00));
            $invoiceNo = TenantCustomerInvoice::generateInvoiceNo($tenant->id, $billingMonth);

            TenantCustomerInvoice::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $cust->reseller_id,
                'customer_id' => $cust->id,
                'invoice_no' => $invoiceNo,
                'billing_month' => $billingMonth,
                'package_id' => $cust->package_id,
                'package_name' => $cust->package?->name ?: ($cust->mikrotik_profile_name ?: ($cust->package_name ?: '10Mbps')),
                'amount' => $monthlyBill,
                'discount' => 0.00,
                'vat_tax' => 0.00,
                'total_payable' => $monthlyBill,
                'paid_amount' => 0.00,
                'due_amount' => $monthlyBill,
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'status' => 'unpaid',
                'auto_generated' => true,
                'notes' => __('Automated monthly recurring bill for :month', ['month' => Carbon::createFromFormat('Y-m', $billingMonth)->translatedFormat('F Y')]),
                'created_by' => Auth::id() ?: 1,
            ]);

            $generatedCount++;
        }

        // Audit Log
        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => Auth::id() ?: 1,
            'actor_name' => Auth::user()?->name ?: __('Admin'),
            'event_type' => 'BATCH_INVOICE_GENERATED',
            'description' => __('Generated :generated invoices for billing month :month (Skipped: :skipped).', [
                'generated' => $generatedCount,
                'month' => $billingMonth,
                'skipped' => $skippedCount,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'billing_month' => $billingMonth,
                'generated' => $generatedCount,
                'skipped' => $skippedCount,
            ],
        ]);

        $msg = __('Successfully generated :generated monthly invoices for :month (:skipped already existed).', [
            'generated' => $generatedCount,
            'month' => $billingMonth,
            'skipped' => $skippedCount,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'generated_count' => $generatedCount,
                'skipped_count' => $skippedCount,
            ]);
        }

        return redirect()->route('tenant.finance.invoices', ['month' => $billingMonth])->with('success', $msg);
    }

    /**
     * Store a Single Custom Invoice
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $user = Auth::user();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $userResellerId = $user?->reseller_id;

        $validated = $request->validate([
            'customer_id' => 'required|exists:tenant_customers,id',
            'billing_month' => 'required|string|regex:/^\d{4}-\d{2}$/',
            'amount' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'vat_tax' => 'nullable|numeric|min:0',
            'due_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $custQuery = TenantCustomer::where('tenant_id', $tenant->id);
        if ($isResellerUser) {
            $custQuery->where('reseller_id', $userResellerId);
        }
        $customer = $custQuery->findOrFail($validated['customer_id']);

        $amount = (float) $validated['amount'];
        $discount = (float) ($validated['discount'] ?? 0.00);
        $vatTax = (float) ($validated['vat_tax'] ?? 0.00);
        $totalPayable = max(0, ($amount + $vatTax) - $discount);

        $invoiceNo = TenantCustomerInvoice::generateInvoiceNo($tenant->id, $validated['billing_month']);

        $invoice = TenantCustomerInvoice::create([
            'tenant_id' => $tenant->id,
            'reseller_id' => $customer->reseller_id,
            'customer_id' => $customer->id,
            'invoice_no' => $invoiceNo,
            'billing_month' => $validated['billing_month'],
            'package_id' => $customer->package_id,
            'package_name' => $customer->package?->name ?: ($customer->mikrotik_profile_name ?: ($customer->package_name ?: __('Custom Invoice'))),
            'amount' => $amount,
            'discount' => $discount,
            'vat_tax' => $vatTax,
            'total_payable' => $totalPayable,
            'paid_amount' => 0.00,
            'due_amount' => $totalPayable,
            'issue_date' => Carbon::now()->toDateString(),
            'due_date' => Carbon::parse($validated['due_date']),
            'status' => 'unpaid',
            'auto_generated' => false,
            'notes' => $validated['notes'] ?? null,
            'created_by' => Auth::id() ?: 1,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __("Invoice ':invoice' created successfully for :customer.", ['invoice' => $invoice->invoice_no, 'customer' => $customer->name]),
                'invoice' => $invoice
            ]);
        }

        return redirect()->route('tenant.finance.invoices', ['month' => $invoice->billing_month])->with('success', __("Invoice ':invoice' created successfully.", ['invoice' => $invoice->invoice_no]));
    }

    /**
     * Show Details of a Single Invoice (JSON for Modal / Print)
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $tenant = $this->getTenant();
        $user = Auth::user();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $userResellerId = $user?->reseller_id;

        $query = TenantCustomerInvoice::where('tenant_id', $tenant->id)
            ->with(['customer', 'reseller', 'package', 'creator']);

        $this->applyActorInvoiceScope($query, $user, (int) $tenant->id);

        $inv = $query->findOrFail($id);

        return response()->json([
            'success' => true,
            'invoice' => [
                'id' => $inv->id,
                'invoice_no' => $inv->invoice_no,
                'billing_month' => $inv->billing_month,
                'formatted_month' => $inv->formatted_month,
                'customer_id' => $inv->customer_id,
                'customer_code' => $inv->customer?->customer_id ?? '--',
                'customer_name' => $inv->customer?->name ?? __('Unknown Customer'),
                'customer_username' => $inv->customer?->username ?? '--',
                'customer_phone' => $inv->customer?->phone ?? '--',
                'customer_address' => $inv->customer?->address ?? '--',
                'customer_zone' => $inv->customer?->zone ?? '--',
                'reseller_name' => $inv->reseller?->name ?? __('ISP HQ Direct'),
                'package_name' => $inv->package_name ?: ($inv->package?->name ?? __('Internet Service')),
                'amount' => (float) $inv->amount,
                'discount' => (float) $inv->discount,
                'vat_tax' => (float) $inv->vat_tax,
                'total_payable' => (float) $inv->total_payable,
                'paid_amount' => (float) $inv->paid_amount,
                'due_amount' => (float) $inv->due_amount,
                'issue_date' => $inv->issue_date?->translatedFormat('d M Y') ?? '--',
                'due_date' => $inv->due_date?->translatedFormat('d M Y') ?? '--',
                'paid_at' => $inv->paid_at?->translatedFormat('d M Y, h:i A') ?? '--',
                'payment_method' => $inv->payment_method_name,
                'status' => $inv->status,
                'status_badge' => $inv->status_badge,
                'notes' => $inv->notes,
                'company_name' => $tenant->company_name ?? $tenant->name,
                'company_phone' => $tenant->phone ?? '',
                'company_email' => $tenant->email ?? '',
                'company_address' => $tenant->address ?? '',
            ]
        ]);
    }

    /**
     * Record Payment for an Invoice
     */
    public function recordPayment(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $user = Auth::user();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $userResellerId = $user?->reseller_id;

        $validated = $request->validate([
            'amount_paying' => 'required|numeric|min:0.01',
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|string|in:cash,bkash,nagad,rocket,pos,online,bank,wallet',
            'transaction_id' => 'nullable|string|max:100',
            'request_key' => 'required|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);
        $payingAmount = (float) $validated['amount_paying'];
        $discount = (float) ($validated['discount'] ?? 0.00);
        $method = $validated['payment_method'];
        $requestKey = trim($validated['request_key']);
        $currency = $tenant->currency_symbol ?? '৳';

        $result = DB::transaction(function () use (
            $tenant, $user, $userResellerId, $isResellerUser, $id, $payingAmount, $discount,
            $method, $requestKey, $validated, $request, $currency
        ): array {
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $invoiceQuery = TenantCustomerInvoice::where('tenant_id', $tenant->id);
            $this->applyActorInvoiceScope($invoiceQuery, $user, (int) $tenant->id);
            $invoice = $invoiceQuery->whereKey($id)->lockForUpdate()->firstOrFail();
            $customer = TenantCustomer::where('tenant_id', $tenant->id)
                ->whereKey($invoice->customer_id)->lockForUpdate()->firstOrFail();

            $existingPayment = TenantCustomerPayment::where('tenant_id', $tenant->id)
                ->where('request_key', $requestKey)->first();
            if ($existingPayment) {
                $samePayment = (int) $existingPayment->invoice_id === (int) $invoice->id
                    && round((float) $existingPayment->amount, 2) === round($payingAmount, 2)
                    && round((float) $existingPayment->discount, 2) === round($discount, 2)
                    && (string) $existingPayment->payment_method === $method;
                abort_unless($samePayment, 409, __('This payment request key was already used for a different transaction.'));

                return [
                    'already_processed' => true,
                    'invoice' => $invoice,
                    'customer' => $customer,
                    'receipt_no' => $existingPayment->invoice_no,
                    'reactivated' => false,
                ];
            }

            abort_if(
                in_array($invoice->status, ['paid', 'cancelled'], true) || (float) $invoice->due_amount <= 0,
                422,
                __('This invoice is already paid or unavailable for payment.')
            );
            $currentDue = round((float) $invoice->due_amount, 2);
            $coverage = round($payingAmount + $discount, 2);
            abort_if($coverage > $currentDue, 422, __('Payment and discount cannot exceed the invoice due amount.'));

            $invoice->paid_amount = round((float) $invoice->paid_amount + $payingAmount, 2);
            $invoice->discount = round((float) $invoice->discount + $discount, 2);
            $invoice->total_payable = max(
                (float) $invoice->paid_amount,
                round((float) $invoice->total_payable - $discount, 2)
            );
            $invoice->due_amount = max(0, round($currentDue - $coverage, 2));
            $invoice->paid_at = $invoice->due_amount <= 0 ? Carbon::now() : null;
            $invoice->payment_method = $method;
            $invoice->status = $invoice->due_amount <= 0 ? 'paid' : 'partially_paid';
            $invoice->save();

            $policy = app(CustomerPaymentPolicy::class)->calculate(
                oldDue: (float) $customer->due_amount,
                oldExpiry: $customer->expiry_date ? Carbon::parse($customer->expiry_date) : null,
                monthlyBill: (float) ($customer->monthly_bill > 0 ? $customer->monthly_bill : $invoice->amount),
                mode: 'due',
                amountPaid: $payingAmount,
                discount: $discount,
                months: 1,
                extendValidity: true,
                reactivateRequested: true,
            );
            $customer->due_amount = $policy['new_due'];
            if ($policy['new_expiry']) {
                $customer->expiry_date = $policy['new_expiry'];
            }
            $reactivated = false;
            if ($policy['can_reactivate'] && in_array($customer->status, ['due', 'expired', 'suspended'], true)) {
                $customer->status = 'active';
                $customer->online_status = 'offline';
                $reactivated = true;
            }
            $customer->save();

            $receiptNo = TenantCustomerPayment::generateInvoiceNo($tenant->id);
            $payment = TenantCustomerPayment::create([
                'tenant_id' => $tenant->id,
                'customer_id' => $customer->id,
                'invoice_id' => $invoice->id,
                'invoice_no' => $receiptNo,
                'billing_month' => $invoice->billing_month ?: Carbon::now()->format('Y-m'),
                'amount' => $payingAmount,
                'discount' => $discount,
                'payment_method' => $method,
                'transaction_id' => $validated['transaction_id'] ?? null,
                'request_key' => $requestKey,
                'collected_by' => Auth::id() ?: 1,
                'status' => 'completed',
                'notes' => __('Payment for Invoice #:invoice.', ['invoice' => $invoice->invoice_no])
                    . (!empty($validated['notes']) ? ' ' . $validated['notes'] : ''),
                'paid_at' => Carbon::now(),
            ]);

            DB::table('tenant_customer_payment_allocations')->insert([
                'tenant_id' => $tenant->id,
                'payment_id' => $payment->id,
                'invoice_id' => $invoice->id,
                'amount' => $payingAmount,
                'discount' => $discount,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            TenantActivityLog::create([
                'tenant_id' => $tenant->id,
                'actor_type' => 'App\Models\User',
                'actor_id' => Auth::id() ?: 1,
                'actor_name' => Auth::user()?->name ?: __('Admin'),
                'event_type' => 'INVOICE_PAYMENT_COLLECTED',
                'description' => __("Collected payment of :currency:amount for invoice ':invoice' from :customer.", [
                    'currency' => $currency,
                    'amount' => $payingAmount,
                    'invoice' => $invoice->invoice_no,
                    'customer' => $customer->name,
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => [
                    'invoice_id' => $invoice->id,
                    'invoice_no' => $invoice->invoice_no,
                    'amount' => $payingAmount,
                    'discount' => $discount,
                    'payment_method' => $method,
                    'receipt_no' => $receiptNo,
                    'request_key' => $requestKey,
                ],
            ]);

            return [
                'already_processed' => false,
                'invoice' => $invoice,
                'customer' => $customer,
                'receipt_no' => $receiptNo,
                'reactivated' => $reactivated,
            ];
        });

        $invoice = $result['invoice'];
        $customer = $result['customer'];
        $receiptNo = $result['receipt_no'];

        $mikrotikReactivated = false;
        if (!$result['already_processed'] && $result['reactivated']) {
            try {
                $mikrotikApi = new MikrotikApiService();
                $syncRes = $mikrotikApi->syncCustomerToMikrotik($customer);
                if ($syncRes['success']) {
                    $mikrotikReactivated = true;
                }
            } catch (\Exception $e) {
                // Non-blocking
            }

            try {
                $radiusService = new RadiusService();
                $radiusService->syncCustomerSubscriber($customer);
            } catch (\Exception $e) {
                // Non-blocking
            }
        }

        $msg = $result['already_processed']
            ? __('This payment was already processed as receipt :invoice.', ['invoice' => $receiptNo])
            : ($mikrotikReactivated
            ? __('Payment of :currency:amount received successfully for Invoice :invoice & MikroTik Line Reactivated!', [
                'currency' => $currency,
                'amount' => number_format($payingAmount, 2),
                'invoice' => $invoice->invoice_no,
            ])
            : __('Payment of :currency:amount received successfully for Invoice :invoice!', [
                'currency' => $currency,
                'amount' => number_format($payingAmount, 2),
                'invoice' => $invoice->invoice_no,
            ]));

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'invoice' => $invoice,
                'receipt_no' => $receiptNo,
                'already_processed' => $result['already_processed'],
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Cancel an Invoice
     */
    public function cancel(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $user = Auth::user();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $userResellerId = $user?->reseller_id;

        $query = TenantCustomerInvoice::where('tenant_id', $tenant->id);
        $this->applyActorInvoiceScope($query, $user, (int) $tenant->id);
        $invoice = $query->findOrFail($id);

        $invoice->status = 'cancelled';
        $invoice->save();

        TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => Auth::id() ?: 1,
            'actor_name' => Auth::user()?->name ?: __('Admin'),
            'event_type' => 'INVOICE_CANCELLED',
            'description' => __("Cancelled invoice ':invoice'.", ['invoice' => $invoice->invoice_no]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => ['invoice_id' => $invoice->id, 'invoice_no' => $invoice->invoice_no],
        ]);

        $msg = __("Invoice ':invoice' has been cancelled.", ['invoice' => $invoice->invoice_no]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Delete an Invoice
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $user = Auth::user();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $userResellerId = $user?->reseller_id;

        $query = TenantCustomerInvoice::where('tenant_id', $tenant->id);
        $this->applyActorInvoiceScope($query, $user, (int) $tenant->id);
        $invoice = $query->findOrFail($id);

        if ($invoice->paid_amount > 0) {
            $errMsg = __("Cannot delete invoice ':invoice' because payments have already been collected against it.", ['invoice' => $invoice->invoice_no]);
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $errMsg], 422);
            }
            return back()->with('error', $errMsg);
        }

        $invNo = $invoice->invoice_no;
        $invoice->delete();

        $deletedMsg = __("Invoice ':invoice' deleted successfully.", ['invoice' => $invNo]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $deletedMsg]);
        }

        return back()->with('success', $deletedMsg);
    }

    /**
     * Display Billing Catch-Up & Uninvoiced Queue.
     * Identifies all subscribers needing a subscription invoice for their current/upcoming cycle.
     */
    public function billingCatchUp(Request $request): View
    {
        $tenant = $this->getTenant();
        $user = Auth::user();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $userResellerId = $user?->reseller_id;

        // 1. Inputs & Filters
        $search = trim($request->input('search', ''));
        $partnerFilter = $request->input('partner_id', 'all');
        $zoneFilter = $request->input('zone_id', 'all');
        $overdueFilter = $request->input('overdue_range', 'all'); // upcoming, overdue_1_7, overdue_8_plus
        $targetDateType = $request->input('target_date_type', 'all'); // 'all', 'today', 'tomorrow', 'next_3_days', 'overdue', 'custom'
        $customDate = $request->input('custom_date', '');
        $packageFilter = $request->input('package_id', 'all');
        $perPage = $request->input('per_page', 20);

        $settings = TenantAutomationSetting::firstOrCreate(['tenant_id' => $tenant->id]);
        $leadDays = (int) ($settings->billing_generation_day ?: 3);
        $targetDate = Carbon::today()->addDays($leadDays);

        // 2. Base Uninvoiced Query
        $baseQuery = TenantCustomer::where('tenant_id', $tenant->id)
            ->whereIn('status', ['active', 'due', 'suspended', 'expired'])
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', $targetDate)
            ->whereNotExists(function ($sub) use ($tenant) {
                $sub->select(DB::raw(1))
                    ->from('tenant_customer_invoices')
                    ->whereColumn('tenant_customer_invoices.customer_id', 'tenant_customers.id')
                    ->where('tenant_customer_invoices.tenant_id', $tenant->id)
                    ->where(function ($q) {
                        $monthExpr = DB::connection()->getDriverName() === 'sqlite'
                            ? "strftime('%Y-%m', tenant_customers.expiry_date)"
                            : "DATE_FORMAT(tenant_customers.expiry_date, '%Y-%m')";
                        $q->whereRaw("tenant_customer_invoices.billing_month = {$monthExpr}")
                          ->orWhereRaw("DATE(tenant_customer_invoices.due_date) = DATE(tenant_customers.expiry_date)");
                    });
            });

        if ($isResellerUser) {
            $baseQuery->where('reseller_id', $userResellerId);
        }

        // 3. 6 KPI Cards Stats Calculation
        $totalUninvoicedCount = (clone $baseQuery)->count();
        $totalUnbilledAmount = (float) (clone $baseQuery)->sum(DB::raw("COALESCE(monthly_bill, 0)"));
        $todayExpiringCount = (clone $baseQuery)->whereDate('expiry_date', Carbon::today())->count();
        $alreadyOverdueCount = (clone $baseQuery)->whereDate('expiry_date', '<', Carbon::today())->count();
        $upcoming3DaysCount = (clone $baseQuery)->whereDate('expiry_date', '>', Carbon::today())->whereDate('expiry_date', '<=', Carbon::today()->addDays(3))->count();
        $directCount = (clone $baseQuery)->whereNull('reseller_id')->count();
        $partnerCount = (clone $baseQuery)->whereNotNull('reseller_id')->count();

        // Automation Cron Engine Health & Last Run
        $lastCronLog = AutomationLog::where('tenant_id', $tenant->id)->latest('id')->first();
        $lastCronRunText = $lastCronLog?->created_at ? $lastCronLog->created_at->diffForHumans() : __('No Cron Log');
        $isCronHealthy = $lastCronLog && $lastCronLog->created_at->diffInHours(now()) <= 26;

        // 4. Partner-Wise Breakdown Grouping
        $partnerBreakdownQuery = (clone $baseQuery)
            ->select('reseller_id', DB::raw('count(*) as count'), DB::raw('sum(COALESCE(monthly_bill, 0)) as amount'))
            ->groupBy('reseller_id')
            ->with('reseller')
            ->get();

        // 5. Apply User Filters for Table Display
        $query = (clone $baseQuery)->with(['package', 'zone', 'reseller']);

        // Explicit Target Date Filter
        if ($targetDateType === 'today') {
            $query->whereDate('expiry_date', Carbon::today());
        } elseif ($targetDateType === 'tomorrow') {
            $query->whereDate('expiry_date', Carbon::tomorrow());
        } elseif ($targetDateType === 'next_3_days') {
            $query->whereDate('expiry_date', '>', Carbon::today())
                  ->whereDate('expiry_date', '<=', Carbon::today()->addDays(3));
        } elseif ($targetDateType === 'overdue') {
            $query->whereDate('expiry_date', '<', Carbon::today());
        } elseif ($targetDateType === 'custom' && !empty($customDate)) {
            $query->whereDate('expiry_date', Carbon::parse($customDate)->toDateString());
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('customer_id', 'like', "%{$search}%");
            });
        }

        if ($partnerFilter === 'direct') {
            $query->whereNull('reseller_id');
        } elseif ($partnerFilter !== 'all' && !empty($partnerFilter)) {
            $query->where('reseller_id', (int)$partnerFilter);
        }

        if ($zoneFilter !== 'all' && !empty($zoneFilter)) {
            $query->where('zone_id', (int)$zoneFilter);
        }

        if ($packageFilter !== 'all' && !empty($packageFilter)) {
            $query->where('package_id', (int)$packageFilter);
        }

        if ($targetDateType === 'all' && $overdueFilter !== 'all') {
            if ($overdueFilter === 'upcoming') {
                $query->whereDate('expiry_date', '>', Carbon::today());
            } elseif ($overdueFilter === 'overdue_1_7') {
                $query->whereDate('expiry_date', '<=', Carbon::today())
                      ->whereDate('expiry_date', '>=', Carbon::today()->subDays(7));
            } elseif ($overdueFilter === 'overdue_8_plus') {
                $query->whereDate('expiry_date', '<', Carbon::today()->subDays(7));
            }
        }

        // Active filtered scope count & amount (for dynamic generate button)
        $filteredTargetCount = (clone $query)->count();
        $filteredTargetAmount = (float) (clone $query)->sum(DB::raw("COALESCE(monthly_bill, 0)"));

        // Order by oldest expiry date first
        $query->orderBy('expiry_date', 'asc');

        if ($perPage === 'all') {
            $total = (clone $query)->count();
            $subscribers = $query->paginate($total > 0 ? $total : 20)->withQueryString();
        } else {
            $perPageInt = in_array((int)$perPage, [15, 20, 30, 50, 100, 250, 500], true) ? (int)$perPage : 20;
            $subscribers = $query->paginate($perPageInt)->withQueryString();
        }

        // Auxiliary Filter Lists
        $resellers = TenantReseller::where('tenant_id', $tenant->id)->orderBy('name')->get();
        $zones = TenantCoverageZone::where('tenant_id', $tenant->id)->orderBy('name')->get();
        $packages = TenantInternetPackage::where('tenant_id', $tenant->id)->orderBy('price')->get();
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        $generateBtnText = match($targetDateType) {
            'today' => __("Generate Today's Bills (:count)", ['count' => number_format($filteredTargetCount)]),
            'tomorrow' => __("Generate Tomorrow's Bills (:count)", ['count' => number_format($filteredTargetCount)]),
            'next_3_days' => __('Generate Next 3 Days (:count)', ['count' => number_format($filteredTargetCount)]),
            'overdue' => __('Generate Overdue Catch-Up (:count)', ['count' => number_format($filteredTargetCount)]),
            'custom' => __('Generate for :date (:count)', [
                'date' => !empty($customDate) ? Carbon::parse($customDate)->translatedFormat('d M') : __('Date'),
                'count' => number_format($filteredTargetCount),
            ]),
            default => __('Generate All Catch-Up Invoices (:count)', ['count' => number_format($filteredTargetCount)]),
        };

        $targetDateLabel = match($targetDateType) {
            'today' => __("Today's Expiring Subscribers (:date)", ['date' => Carbon::today()->translatedFormat('d M Y')]),
            'tomorrow' => __("Tomorrow's Expiring Subscribers (:date)", ['date' => Carbon::tomorrow()->translatedFormat('d M Y')]),
            'next_3_days' => __('Next 3 Days Subscribers'),
            'overdue' => __('Past Overdue Subscribers'),
            'custom' => __('Subscribers Expiring on :date', [
                'date' => !empty($customDate) ? Carbon::parse($customDate)->translatedFormat('d M Y') : __('Selected Date'),
            ]),
            default => __('All Uninvoiced Queue'),
        };

        return view('tenant.finance.billing_catchup', compact(
            'tenant',
            'subscribers',
            'totalUninvoicedCount',
            'totalUnbilledAmount',
            'todayExpiringCount',
            'alreadyOverdueCount',
            'upcoming3DaysCount',
            'filteredTargetCount',
            'filteredTargetAmount',
            'generateBtnText',
            'targetDateLabel',
            'directCount',
            'partnerCount',
            'lastCronRunText',
            'isCronHealthy',
            'partnerBreakdownQuery',
            'resellers',
            'zones',
            'packages',
            'currencySymbol',
            'search',
            'partnerFilter',
            'zoneFilter',
            'overdueFilter',
            'targetDateType',
            'customDate',
            'packageFilter',
            'perPage',
            'isResellerUser'
        ));
    }

    /**
     * Execute Batch or Single Catch-Up Invoicing
     */
    public function executeBillingCatchUp(Request $request): JsonResponse
    {
        $tenant = $this->getTenant();
        $user = Auth::user();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $userResellerId = $user?->reseller_id;

        $customerIds = $request->input('customer_ids', []);
        $scope = $request->input('scope', 'selected'); // 'selected', 'partner', 'all', 'filtered'
        $targetResellerId = $request->input('partner_id');
        $targetDateType = $request->input('target_date_type', 'all');
        $customDate = $request->input('custom_date');

        $settings = TenantAutomationSetting::firstOrCreate(['tenant_id' => $tenant->id]);
        $leadDays = (int) ($settings->billing_generation_day ?: 3);
        $targetDate = Carbon::today()->addDays($leadDays);

        $query = TenantCustomer::where('tenant_id', $tenant->id)
            ->whereIn('status', ['active', 'due', 'suspended', 'expired'])
            ->whereNotNull('expiry_date');

        // Apply Target Date Criteria
        if ($targetDateType === 'today') {
            $query->whereDate('expiry_date', Carbon::today());
        } elseif ($targetDateType === 'tomorrow') {
            $query->whereDate('expiry_date', Carbon::tomorrow());
        } elseif ($targetDateType === 'next_3_days') {
            $query->whereDate('expiry_date', '>', Carbon::today())
                  ->whereDate('expiry_date', '<=', Carbon::today()->addDays(3));
        } elseif ($targetDateType === 'overdue') {
            $query->whereDate('expiry_date', '<', Carbon::today());
        } elseif ($targetDateType === 'custom' && !empty($customDate)) {
            $query->whereDate('expiry_date', Carbon::parse($customDate)->toDateString());
        } else {
            $query->whereDate('expiry_date', '<=', $targetDate);
        }

        if ($isResellerUser) {
            $query->where('reseller_id', $userResellerId);
        } elseif ($user && $user->isCollector()) {
            $zoneIds = TenantCoverageZone::where('tenant_id', $tenant->id)->where('staff_id', $user->id)->pluck('id');
            $zoneNames = TenantCoverageZone::where('tenant_id', $tenant->id)->where('staff_id', $user->id)->pluck('name');
            $query->where(function ($scope) use ($user, $zoneIds, $zoneNames): void {
                $scope->where('assigned_collector_id', $user->id);
                if ($zoneIds->isNotEmpty()) {
                    $scope->orWhereIn('zone_id', $zoneIds);
                }
                if ($zoneNames->isNotEmpty()) {
                    $scope->orWhereIn('zone', $zoneNames);
                }
            });
        } elseif ($scope === 'partner') {
            if ($targetResellerId === 'direct') {
                $query->whereNull('reseller_id');
            } elseif (!empty($targetResellerId) && $targetResellerId !== 'all') {
                $query->where('reseller_id', (int)$targetResellerId);
            }
        } elseif ($scope === 'selected' && !empty($customerIds)) {
            $query->whereIn('id', (array)$customerIds);
        }

        // Direct SQL filter to exclude already invoiced users for the cycle
        $query->whereNotExists(function ($sub) use ($tenant) {
            $sub->select(DB::raw(1))
                ->from('tenant_customer_invoices')
                ->whereColumn('tenant_customer_invoices.customer_id', 'tenant_customers.id')
                ->where('tenant_customer_invoices.tenant_id', $tenant->id)
                ->where(function ($q) {
                    $q->whereRaw("tenant_customer_invoices.billing_month = DATE_FORMAT(tenant_customers.expiry_date, '%Y-%m')")
                      ->orWhereRaw("DATE(tenant_customer_invoices.due_date) = DATE(tenant_customers.expiry_date)");
                });
        });

        $candidates = $query->with('package')->get();
        $generatedCount = 0;
        $skippedCount = 0;
        $totalBilled = 0.00;

        $radiusService = new RadiusService();

        foreach ($candidates as $customer) {
            $billingMonth = Carbon::parse($customer->expiry_date)->format('Y-m');
            $targetExpiryDate = Carbon::parse($customer->expiry_date);

            // Double check idempotency
            $exists = TenantCustomerInvoice::where('tenant_id', $tenant->id)
                ->where('customer_id', $customer->id)
                ->where(function ($q) use ($billingMonth, $targetExpiryDate) {
                    $q->where('billing_month', $billingMonth)
                      ->orWhereDate('due_date', $targetExpiryDate->toDateString());
                })
                ->exists();

            if ($exists) {
                $skippedCount++;
                continue;
            }

            $monthlyBill = (float)($customer->monthly_bill > 0 ? $customer->monthly_bill : ($customer->package?->price ?? 0.00));
            if ($monthlyBill <= 0) {
                $skippedCount++;
                continue;
            }

            $invoiceNo = TenantCustomerInvoice::generateInvoiceNo($tenant->id, $billingMonth);

            TenantCustomerInvoice::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $customer->reseller_id,
                'customer_id' => $customer->id,
                'invoice_no' => $invoiceNo,
                'billing_month' => $billingMonth,
                'package_id' => $customer->package_id,
                'package_name' => $customer->package_display_name ?: ($customer->package?->name ?? __('Internet Package')),
                'amount' => $monthlyBill,
                'discount' => 0.00,
                'vat_tax' => 0.00,
                'total_payable' => $monthlyBill,
                'total_amount' => $monthlyBill,
                'paid_amount' => 0.00,
                'due_amount' => $monthlyBill,
                'issue_date' => Carbon::today()->toDateString(),
                'due_date' => $targetExpiryDate->toDateString(),
                'status' => 'unpaid',
                'auto_generated' => true,
                'notes' => __('Catch-up cycle subscription invoice.'),
                'created_by' => Auth::id() ?: null,
            ]);

            $customer->due_amount = (float)($customer->due_amount ?? 0) + $monthlyBill;
            $customer->save();

            $generatedCount++;
            $totalBilled += $monthlyBill;

            // FreeRADIUS AAA Sync
            try {
                $radiusService->syncCustomerSubscriber($customer);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning("FreeRADIUS sync warning for {$customer->username}: " . $e->getMessage());
            }
        }

        $currency = $tenant->currency_symbol ?? '৳';

        $targetLabel = match($targetDateType) {
            'today' => __('Today (:date)', ['date' => Carbon::today()->translatedFormat('d M')]),
            'tomorrow' => __('Tomorrow (:date)', ['date' => Carbon::tomorrow()->translatedFormat('d M')]),
            'next_3_days' => __('Next 3 Days'),
            'overdue' => __('Already Overdue'),
            'custom' => !empty($customDate) ? Carbon::parse($customDate)->translatedFormat('d M Y') : __('Custom Date'),
            default => __('All Catch-Up Queue'),
        };

        // Activity Trail
        if ($generatedCount > 0) {
            TenantActivityLog::create([
                'tenant_id' => $tenant->id,
                'actor_type' => 'App\Models\User',
                'actor_id' => Auth::id() ?: 1,
                'actor_name' => Auth::user()?->name ?: __('System'),
                'event_type' => 'CATCHUP_BILLING_EXECUTED',
                'description' => __('Executed Catch-Up Billing for [:target]: :count invoices created totaling :currency:amount', [
                    'target' => $targetLabel,
                    'count' => $generatedCount,
                    'currency' => $currency,
                    'amount' => number_format($totalBilled, 2),
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => [
                    'generated_count' => $generatedCount,
                    'total_billed' => $totalBilled,
                    'target_label' => $targetLabel,
                    'scope' => $scope,
                ],
            ]);
        }

        $message = $skippedCount > 0
            ? __('Successfully generated :count catch-up invoices for [:target] totaling :currency:amount. (:skipped skipped as already invoiced/zero bill)', [
                'count' => $generatedCount,
                'target' => $targetLabel,
                'currency' => $currency,
                'amount' => number_format($totalBilled, 2),
                'skipped' => $skippedCount,
            ])
            : __('Successfully generated :count catch-up invoices for [:target] totaling :currency:amount.', [
                'count' => $generatedCount,
                'target' => $targetLabel,
                'currency' => $currency,
                'amount' => number_format($totalBilled, 2),
            ]);

        return response()->json([
            'success' => true,
            'generated_count' => $generatedCount,
            'skipped_count' => $skippedCount,
            'total_billed' => $totalBilled,
            'target_label' => $targetLabel,
            'message' => $message,
        ]);
    }

    /**
     * Scope invoice queries by both reseller ownership and collector assignment.
     */
    /**
     * Determine whether user is an Admin or Manager who can inspect all collected invoices
     * (within their tenant or assigned reseller boundary).
     */
    private function canViewAllCollectedInvoices(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->isOwner() || $user->isIspAdmin()) {
            return true;
        }

        return in_array((string) $user->role, [
            'isp_manager',
            'reseller_admin',
            'reseller_owner',
            'reseller_manager',
        ], true);
    }

    /**
     * Restrict invoice visibility by actor role & reseller boundary.
     *
     * Admins & Managers see all payments within their tenant/reseller scope.
     * Any other staff (collectors, technicians, support, custom roles) only see
     * paid invoices they personally collected (`payments.collected_by = $user->id`).
     */
    private function applyActorInvoiceScope($query, ?User $user, int $tenantId, string $statusFilter = 'all'): void
    {
        if (!$user) {
            return;
        }

        $isResellerUser = $user->isResellerUser() || !empty($user->reseller_id);
        if ($isResellerUser && !empty($user->reseller_id)) {
            $query->where('reseller_id', (int) $user->reseller_id);
        }

        if ($this->canViewAllCollectedInvoices($user)) {
            return;
        }

        if ($statusFilter === 'paid') {
            $query->whereHas('payments', function ($pq) use ($user): void {
                $pq->where('collected_by', $user->id);
            });
            return;
        }

        if ($statusFilter === 'all') {
            $query->where(function ($outer) use ($user, $tenantId): void {
                $outer->whereHas('payments', function ($pq) use ($user): void {
                    $pq->where('collected_by', $user->id);
                });

                if ($user->isCollector()) {
                    $outer->orWhere(function ($nonPaid) use ($user, $tenantId): void {
                        $nonPaid->where('status', '!=', 'paid');
                        $this->applyCollectorInvoiceScope($nonPaid, $user, $tenantId);
                    });
                } else {
                    $outer->orWhere(function ($nonPaid) use ($user): void {
                        $nonPaid->where('status', '!=', 'paid')
                            ->where('created_by', $user->id);
                    });
                }
            });
            return;
        }

        if ($user->isCollector()) {
            $this->applyCollectorInvoiceScope($query, $user, $tenantId);
            return;
        }

        $query->where(function ($scope) use ($user): void {
            $scope->where('created_by', $user->id)
                ->orWhereHas('payments', fn ($pq) => $pq->where('collected_by', $user->id));
        });
    }

    /**
     * Scope invoice queries to a collector's assigned customers and coverage zones.
     */
    private function applyCollectorInvoiceScope($query, User $user, int $tenantId): void
    {
        $zoneIds = TenantCoverageZone::where('tenant_id', $tenantId)
            ->when(!empty($user->reseller_id), fn ($q) => $q->where('reseller_id', (int) $user->reseller_id))
            ->where('staff_id', $user->id)
            ->pluck('id');
        $zoneNames = TenantCoverageZone::where('tenant_id', $tenantId)
            ->when(!empty($user->reseller_id), fn ($q) => $q->where('reseller_id', (int) $user->reseller_id))
            ->where('staff_id', $user->id)
            ->pluck('name');

        $query->whereHas('customer', function ($scope) use ($user, $zoneIds, $zoneNames): void {
            $scope->where('assigned_collector_id', $user->id);
            if ($zoneIds->isNotEmpty()) {
                $scope->orWhereIn('zone_id', $zoneIds);
            }
            if ($zoneNames->isNotEmpty()) {
                $scope->orWhereIn('zone', $zoneNames);
            }
        });
    }

    /**
     * Print a single customer invoice.
     */
    public function printInvoice(Request $request, int $id): View
    {
        $tenant = $this->getTenant();
        $user = Auth::user();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $reseller = $isResellerUser ? $user->reseller : null;

        $query = TenantCustomerInvoice::where('tenant_id', $tenant->id)
            ->with(['customer.package', 'package', 'creator']);
        $this->applyActorInvoiceScope($query, $user, (int) $tenant->id);

        $invoice = $query->findOrFail($id);
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.resellers.customer_invoices_print', [
            'authUser' => $user,
            'reseller' => $reseller,
            'tenant' => $tenant,
            'invoice' => $invoice,
            'currencySymbol' => $currencySymbol,
        ]);
    }

    /**
     * Print filtered customer invoices summary report.
     */
    public function printReport(Request $request): View
    {
        $tenant = $this->getTenant();
        $user = Auth::user();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $reseller = $isResellerUser ? $user->reseller : null;

        [$query, $status, $month] = $this->buildReportInvoiceQuery($request, $tenant->id, $user);
        $invoices = $query->get();
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        return view('tenant.resellers.customer_invoices_print_report', [
            'authUser' => $user,
            'reseller' => $reseller,
            'tenant' => $tenant,
            'invoices' => $invoices,
            'currencySymbol' => $currencySymbol,
            'status' => $status,
            'month' => $month,
        ]);
    }

    /**
     * Export filtered customer invoices to CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $tenant = $this->getTenant();
        $user = Auth::user();
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $reseller = $isResellerUser ? $user->reseller : null;

        [$query] = $this->buildReportInvoiceQuery($request, $tenant->id, $user);
        $invoices = $query->get();
        $prefix = $reseller?->code ?? 'ISP';
        $filename = 'customer_invoices_' . $prefix . '_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($invoices) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                '#', 'Invoice No', 'Billing Month', 'Customer ID', 'Customer Name',
                'Phone', 'Package Profile', 'Bill Amount (BDT)', 'Discount (BDT)',
                'Total Payable (BDT)', 'Paid Amount (BDT)', 'Due Amount (BDT)',
                'Status', 'Issue Date', 'Paid Date',
            ]);

            foreach ($invoices as $idx => $inv) {
                fputcsv($handle, [
                    $idx + 1,
                    $inv->invoice_no,
                    $inv->billing_month,
                    $inv->customer?->customer_id ?? 'N/A',
                    $inv->customer?->name ?? 'N/A',
                    $inv->customer?->phone ?? 'N/A',
                    $inv->package?->name ?? ($inv->package_name ?? 'N/A'),
                    (float) $inv->amount,
                    (float) $inv->discount,
                    (float) $inv->total_payable,
                    (float) $inv->paid_amount,
                    (float) $inv->due_amount,
                    ucfirst($inv->status),
                    $inv->issue_date ? Carbon::parse($inv->issue_date)->format('Y-m-d') : 'N/A',
                    $inv->paid_at ? Carbon::parse($inv->paid_at)->format('Y-m-d') : 'N/A',
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Build scoped invoice query for print/CSV exports.
     */
    private function buildReportInvoiceQuery(Request $request, int $tenantId, ?User $user): array
    {
        $isResellerUser = $user && ($user->isResellerUser() || !empty($user->reseller_id));
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');
        $month = (string) $request->input('month', 'all');
        $packageId = (string) $request->input('package_id', 'all');

        $query = TenantCustomerInvoice::where('tenant_id', $tenantId)
            ->with(['customer.package', 'package'])
            ->latest('id');

        $this->applyActorInvoiceScope($query, $user, $tenantId, $status);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('customer_id', 'like', "%{$search}%")
                         ->orWhere('username', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        if ($status !== 'all' && $status !== '') {
            if (in_array($status, ['due', 'unpaid'], true)) {
                $query->whereIn('status', ['unpaid', 'partial', 'partially_paid', 'due', 'overdue']);
            } elseif (in_array($status, ['partial', 'partially_paid'], true)) {
                $query->whereIn('status', ['partial', 'partially_paid']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($month !== 'all' && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $query->where('billing_month', $month);
        }

        if ($packageId !== 'all' && $packageId !== '') {
            $query->where('package_id', (int) $packageId);
        }

        return [$query, $status, $month];
    }
}
