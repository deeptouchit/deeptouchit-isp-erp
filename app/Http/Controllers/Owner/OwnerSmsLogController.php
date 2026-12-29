<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\SmsLog;
use App\Models\Tenant;
use App\Services\Audit\TenantAuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerSmsLogController extends Controller
{
    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:sms_logs,id'],
        ]);

        $count = DB::transaction(function () use ($validated): int {
            $ids = SmsLog::whereIn('id', $validated['ids'])->orderBy('id')->lockForUpdate()->pluck('id');
            $count = SmsLog::whereIn('id', $ids)->delete();
            if ($count > 0) {
                app(TenantAuditService::class)->log(null, 'sms_logs_bulk_deleted', 'Deleted selected SMS logs.', [
                    'count' => $count,
                    'log_ids' => $ids->all(),
                ]);
            }

            return $count;
        });

        return back()->with('success', "{$count} SMS logs deleted.");
    }

    /**
     * Display a listing of all system & tenant SMS transmission and consumption audit logs.
     */
    public function index(Request $request)
    {
        $allowedPerPage = [15, 20, 30, 50, 100, 250, 500];
        $requestedPerPage = (int) $request->input('per_page', 20);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 20;

        $allowedStatuses = ['delivered', 'sent', 'failed', 'pending'];
        $status = trim((string) $request->input('status', ''));

        $query = SmsLog::with('tenant');

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('recipient_phone', 'like', "%{$search}%")
                    ->orWhere('message_body', 'like', "%{$search}%")
                    ->orWhere('gateway_name', 'like', "%{$search}%")
                    ->orWhere('error_message', 'like', "%{$search}%")
                    ->orWhereHas('tenant', function ($t) use ($search) {
                        $t->where('company_name', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        $smsType = trim((string) $request->input('sms_type', ''));
        if ($smsType !== '') {
            $query->where('sms_type', $smsType);
        }

        $gatewayName = trim((string) $request->input('gateway_name', ''));
        if ($gatewayName !== '') {
            $query->where('gateway_name', $gatewayName);
        }

        if ($status !== '' && in_array($status, $allowedStatuses, true)) {
            $query->where('status', $status);
        }

        $tenantId = trim((string) $request->input('tenant_id', ''));
        if ($tenantId !== '' && ctype_digit($tenantId)) {
            $query->where('tenant_id', (int) $tenantId);
        }

        if ($request->filled('start_date')) {
            try {
                $query->where('created_at', '>=', Carbon::parse($request->input('start_date'))->startOfDay());
            } catch (\Throwable) {
                // Ignore malformed date input
            }
        }

        if ($request->filled('end_date')) {
            try {
                $query->where('created_at', '<=', Carbon::parse($request->input('end_date'))->endOfDay());
            } catch (\Throwable) {
                // Ignore malformed date input
            }
        }

        $logs = $query->latest('created_at')->orderByDesc('id')->paginate($perPage)->withQueryString();

        $totalSmsCount = SmsLog::count();
        $acceptedSmsCount = SmsLog::accepted()->count();
        $unverifiedSmsCount = SmsLog::where('status', 'pending')->count();
        $totalSmsCost = SmsLog::sum('total_cost');
        $deliveredSmsCount = SmsLog::where('status', 'delivered')->count();
        $failedSmsCount = SmsLog::where('status', 'failed')->count();

        $tenants = Tenant::query()
            ->select('id', 'name', 'company_name')
            ->orderByRaw('COALESCE(NULLIF(company_name, ""), name)')
            ->get();

        $smsTypes = SmsLog::query()
            ->whereNotNull('sms_type')
            ->where('sms_type', '!=', '')
            ->distinct()
            ->orderBy('sms_type')
            ->pluck('sms_type');

        $gateways = SmsLog::query()
            ->whereNotNull('gateway_name')
            ->where('gateway_name', '!=', '')
            ->distinct()
            ->orderBy('gateway_name')
            ->pluck('gateway_name');

        return view('owner.sms_logs.index', compact(
            'logs',
            'tenants',
            'totalSmsCount',
            'acceptedSmsCount',
            'unverifiedSmsCount',
            'totalSmsCost',
            'deliveredSmsCount',
            'failedSmsCount',
            'smsTypes',
            'gateways'
        ));
    }
}
