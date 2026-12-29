<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\SaasInvoice;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Services\Audit\TenantAuditService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OwnerRevenueReportController extends Controller
{
    /**
     * Display the Owner Revenue & Income Statement Report.
     */
    public function index(Request $request)
    {
        $preset = (string) $request->input('date_preset', 'this_month');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $tenantId = $request->input('tenant_id');
        $method = $request->input('payment_method');
        $search = trim((string) $request->input('search', ''));
        $allowedStatuses = ['all', 'paid', 'partially_paid', 'unpaid', 'overdue', 'cancelled'];
        $status = (string) $request->input('status', 'all');
        if (! in_array($status, $allowedStatuses, true)) {
            $status = 'all';
        }

        // Parse Date Range
        [$from, $to] = $this->resolveDateRange($preset, $startDate, $endDate);

        // Period base query BEFORE status filter so Outstanding Due is always accurate
        $periodBaseQuery = SaasInvoice::query();
        $this->applyCommonFilters($periodBaseQuery, $search, $tenantId, $method, $from, $to);

        $paidExpr = 'CASE WHEN paid_amount > 0 THEN paid_amount WHEN status = "paid" THEN amount ELSE 0 END';
        $dueExpr = 'CASE WHEN due_amount > 0 THEN due_amount ELSE GREATEST(amount - COALESCE(paid_amount, 0), 0) END';

        // Summary Calculations for Selected Period (independent of table status filter)
        $totalCollectedIncome = (float) (clone $periodBaseQuery)
            ->whereIn('status', ['paid', 'partially_paid'])
            ->sum(DB::raw($paidExpr));

        $totalDiscountGiven = (float) (clone $periodBaseQuery)->sum('discount');

        $totalOutstandingDue = (float) (clone $periodBaseQuery)
            ->whereIn('status', ['unpaid', 'overdue', 'partially_paid'])
            ->sum(DB::raw($dueExpr));

        // Lifetime Metrics
        $lifetimeIncome = (float) SaasInvoice::query()
            ->whereIn('status', ['paid', 'partially_paid'])
            ->sum(DB::raw($paidExpr));

        $lifetimeOutstanding = (float) SaasInvoice::query()
            ->whereIn('status', ['unpaid', 'overdue', 'partially_paid'])
            ->sum(DB::raw($dueExpr));

        // Authoritative MRR from active tenant_subscriptions (normalizing yearly cycles to monthly)
        $currentMrr = (float) TenantSubscription::query()
            ->where('tenant_subscriptions.status', 'active')
            ->join('saas_plans', 'tenant_subscriptions.plan_id', '=', 'saas_plans.id')
            ->sum(DB::raw("CASE WHEN tenant_subscriptions.billing_cycle = 'yearly' THEN COALESCE(saas_plans.yearly_price, saas_plans.monthly_price * 12) / 12 ELSE COALESCE(saas_plans.monthly_price, 0) END"));

        // Filtered Ledger Table Query
        $invoiceQuery = SaasInvoice::with(['tenant', 'plan']);
        $this->applyCommonFilters($invoiceQuery, $search, $tenantId, $method, $from, $to);
        if ($status !== 'all') {
            $invoiceQuery->where('status', $status);
        }
        $totalInvoicesCount = (clone $invoiceQuery)->count();

        // Breakdown by Payment Methods (period, filter-aware)
        $methodBreakdown = (clone $periodBaseQuery)
            ->whereIn('status', ['paid', 'partially_paid'])
            ->select(
                'payment_method',
                DB::raw('count(*) as count'),
                DB::raw("SUM({$paidExpr}) as total")
            )
            ->groupBy('payment_method')
            ->orderByDesc('total')
            ->get();

        // Breakdown by SaaS Plans (period, filter-aware)
        $planBreakdown = (clone $periodBaseQuery)
            ->whereIn('status', ['paid', 'partially_paid'])
            ->select(
                'saas_plan_id',
                DB::raw('count(*) as count'),
                DB::raw("SUM({$paidExpr}) as total")
            )
            ->groupBy('saas_plan_id')
            ->with('plan')
            ->orderByDesc('total')
            ->get();

        // Filter-aware Single GROUP BY Chart Trend (no N+1)
        [$chartLabels, $chartData] = $this->buildTrendSeries(
            $preset,
            $from,
            $to,
            $search,
            $tenantId,
            $method,
            $paidExpr
        );

        // Paginated Invoices List
        $allowedPerPage = [15, 20, 30, 50, 100, 250, 500];
        $requestedPerPage = (int) $request->input('per_page', 20);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 20;
        $invoices = $invoiceQuery->latest('created_at')->paginate($perPage)->withQueryString();

        $tenantsList = Tenant::query()
            ->select('id', 'name', 'company_name')
            ->orderByRaw('COALESCE(NULLIF(company_name, ""), name)')
            ->get();

        $generalSettings = Setting::getGroup('general');
        $currencyCode = (string) ($generalSettings['currency_code'] ?? config('app.currency', 'BDT'));
        $currencySymbol = (string) ($generalSettings['currency_symbol'] ?? $currencyCode);

        return view('owner.reports.revenue', compact(
            'invoices',
            'tenantsList',
            'preset',
            'from',
            'to',
            'tenantId',
            'method',
            'status',
            'totalInvoicesCount',
            'totalCollectedIncome',
            'totalDiscountGiven',
            'totalOutstandingDue',
            'lifetimeIncome',
            'lifetimeOutstanding',
            'currentMrr',
            'methodBreakdown',
            'planBreakdown',
            'chartLabels',
            'chartData',
            'currencyCode',
            'currencySymbol'
        ));
    }

    /**
     * Export the filtered income report to CSV safely with chunking & formula-injection protection.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $preset = (string) $request->input('date_preset', 'this_month');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $tenantId = $request->input('tenant_id');
        $method = $request->input('payment_method');
        $search = trim((string) $request->input('search', ''));
        $allowedStatuses = ['all', 'paid', 'partially_paid', 'unpaid', 'overdue', 'cancelled'];
        $status = (string) $request->input('status', 'all');
        if (! in_array($status, $allowedStatuses, true)) {
            $status = 'all';
        }

        [$from, $to] = $this->resolveDateRange($preset, $startDate, $endDate);

        $query = SaasInvoice::with(['tenant', 'plan']);
        $this->applyCommonFilters($query, $search, $tenantId, $method, $from, $to);
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $currencyCode = (string) (Setting::getGroup('general')['currency_code'] ?? 'BDT');
        $filename = 'owner_revenue_report_' . now()->format('Y_m_d_His') . '.csv';

        app(TenantAuditService::class)->log(
            null,
            'owner_revenue_report_exported',
            'Owner exported revenue report CSV.',
            ['preset' => $preset, 'status' => $status, 'tenant_id' => $tenantId, 'method' => $method]
        );

        $sanitize = static function (mixed $value): string {
            $str = (string) ($value ?? '');
            return preg_match('/^[=+\-@\t\r]/', $str) ? "'" . $str : $str;
        };

        return new StreamedResponse(function () use ($query, $currencyCode, $sanitize) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Invoice #',
                'Date',
                'ISP Tenant',
                'Plan',
                'Payment Method',
                'Trx ID',
                "Amount ({$currencyCode})",
                "Paid ({$currencyCode})",
                "Discount ({$currencyCode})",
                'Status',
            ]);

            $query->latest('created_at')->chunk(200, function ($rows) use ($handle, $sanitize) {
                foreach ($rows as $row) {
                    $paid = (float) ($row->paid_amount > 0 ? $row->paid_amount : ($row->status === 'paid' ? $row->amount : 0));
                    fputcsv($handle, [
                        $sanitize($row->invoice_no ?? '#INV-' . $row->id),
                        $row->created_at?->format('Y-m-d H:i:s') ?? '',
                        $sanitize($row->tenant?->company_name ?: $row->tenant?->name ?: 'N/A'),
                        $sanitize($row->plan?->name ?? 'Standard'),
                        $sanitize(ucfirst((string) ($row->payment_method ?: 'Manual'))),
                        $sanitize($row->trx_id ?: 'N/A'),
                        number_format((float) $row->amount, 2, '.', ''),
                        number_format($paid, 2, '.', ''),
                        number_format((float) $row->discount, 2, '.', ''),
                        ucfirst(str_replace('_', ' ', (string) $row->status)),
                    ]);
                }
            });

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Apply shared search, tenant, method, and date-range filters.
     */
    private function applyCommonFilters(
        Builder $query,
        string $search,
        mixed $tenantId,
        mixed $method,
        ?Carbon $from,
        ?Carbon $to
    ): void {
        if ($from && $to) {
            $query->whereBetween('created_at', [$from, $to]);
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhere('trx_id', 'like', "%{$search}%")
                    ->orWhereHas('tenant', function (Builder $tenant) use ($search) {
                        $tenant->where('company_name', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('domain', 'like', "%{$search}%");
                    });
            });
        }

        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        if ($method) {
            $query->where('payment_method', $method);
        }
    }

    /**
     * Build a filter-aware income trend series with a single GROUP BY query.
     */
    private function buildTrendSeries(
        string $preset,
        ?Carbon $from,
        ?Carbon $to,
        string $search,
        mixed $tenantId,
        mixed $method,
        string $paidExpr
    ): array {
        $groupMonthly = in_array($preset, ['this_year', 'all_time'], true)
            || ($from && $to && $from->diffInDays($to) > 62);

        $dateCol = 'COALESCE(paid_at, created_at)';
        $trendQuery = SaasInvoice::query()->whereIn('status', ['paid', 'partially_paid']);

        if ($search !== '') {
            $trendQuery->where(function (Builder $q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhere('trx_id', 'like', "%{$search}%")
                    ->orWhereHas('tenant', function (Builder $tenant) use ($search) {
                        $tenant->where('company_name', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('domain', 'like', "%{$search}%");
                    });
            });
        }
        if ($tenantId) {
            $trendQuery->where('tenant_id', $tenantId);
        }
        if ($method) {
            $trendQuery->where('payment_method', $method);
        }

        $labels = [];
        $data = [];

        if ($groupMonthly) {
            $rangeStart = $from ? $from->copy()->startOfMonth() : now()->subMonths(11)->startOfMonth();
            $rangeEnd = $to ? $to->copy()->endOfMonth() : now()->endOfMonth();

            $rows = $trendQuery
                ->whereRaw("{$dateCol} BETWEEN ? AND ?", [$rangeStart, $rangeEnd])
                ->selectRaw("DATE_FORMAT({$dateCol}, '%Y-%m') as bucket, SUM({$paidExpr}) as total")
                ->groupBy('bucket')
                ->pluck('total', 'bucket');

            $cursor = $rangeStart->copy();
            $guard = 0;
            while ($cursor->lte($rangeEnd) && $guard < 24) {
                $key = $cursor->format('Y-m');
                $labels[] = $cursor->format('M Y');
                $data[] = round((float) ($rows[$key] ?? 0), 2);
                $cursor->addMonth();
                $guard++;
            }
        } else {
            $rangeStart = ($from ?? now()->subDays(13))->copy()->startOfDay();
            $rangeEnd = ($to ?? now())->copy()->endOfDay();

            $rows = $trendQuery
                ->whereRaw("{$dateCol} BETWEEN ? AND ?", [$rangeStart, $rangeEnd])
                ->selectRaw("DATE({$dateCol}) as bucket, SUM({$paidExpr}) as total")
                ->groupBy('bucket')
                ->pluck('total', 'bucket');

            $cursor = $rangeStart->copy();
            $guard = 0;
            while ($cursor->lte($rangeEnd) && $guard < 63) {
                $key = $cursor->toDateString();
                $labels[] = $cursor->format('d M');
                $data[] = round((float) ($rows[$key] ?? 0), 2);
                $cursor->addDay();
                $guard++;
            }
        }

        return [$labels, $data];
    }

    /**
     * Helper to resolve start and end dates safely.
     */
    private function resolveDateRange(?string $preset, ?string $start, ?string $end): array
    {
        switch ($preset) {
            case 'today':
                return [now()->startOfDay(), now()->endOfDay()];
            case 'yesterday':
                return [now()->subDay()->startOfDay(), now()->subDay()->endOfDay()];
            case 'this_week':
                return [now()->startOfWeek(), now()->endOfWeek()];
            case 'this_month':
                return [now()->startOfMonth(), now()->endOfMonth()];
            case 'last_month':
                return [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()];
            case 'this_year':
                return [now()->startOfYear(), now()->endOfYear()];
            case 'all_time':
                return [null, null];
            case 'custom':
                try {
                    if ($start && $end) {
                        $s = Carbon::parse($start)->startOfDay();
                        $e = Carbon::parse($end)->endOfDay();
                        if ($s->lte($e)) {
                            return [$s, $e];
                        }
                        return [$e->copy()->startOfDay(), $s->copy()->endOfDay()];
                    }
                } catch (\Throwable) {
                    // Fall through to current month if malformed date
                }
                return [now()->startOfMonth(), now()->endOfMonth()];
            default:
                return [now()->startOfMonth(), now()->endOfMonth()];
        }
    }
}
