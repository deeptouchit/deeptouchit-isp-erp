<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\SmsLog;
use App\Models\Tenant;
use App\Services\Audit\TenantAuditService;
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
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'sms_type' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'in:delivered,sent,failed,pending'],
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'per_page' => ['nullable', 'integer', 'in:15,20,30,50,100,250,500'],
        ]);
        $query = SmsLog::with('tenant');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('recipient_phone', 'like', "%{$search}%")
                  ->orWhere('message_body', 'like', "%{$search}%")
                  ->orWhere('gateway_name', 'like', "%{$search}%")
                  ->orWhereHas('tenant', function ($t) use ($search) {
                      $t->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('sms_type')) {
            $query->where('sms_type', $request->sms_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->tenant_id);
        }

        $logs = $query->latest()->paginate($request->integer('per_page', 15))->withQueryString();

        $totalSmsCount = SmsLog::count();
        $acceptedSmsCount = SmsLog::accepted()->count();
        $unverifiedSmsCount = SmsLog::where('status', 'pending')->count();
        $totalSmsCost = SmsLog::sum('total_cost');
        $deliveredSmsCount = SmsLog::where('status', 'delivered')->count();
        $failedSmsCount = SmsLog::where('status', 'failed')->count();
        $tenants = Tenant::orderBy('name')->get();
        $smsTypes = SmsLog::query()->whereNotNull('sms_type')->distinct()->orderBy('sms_type')->pluck('sms_type');

        return view('owner.sms_logs.index', compact(
            'logs',
            'tenants',
            'totalSmsCount',
            'acceptedSmsCount',
            'unverifiedSmsCount',
            'totalSmsCost',
            'deliveredSmsCount',
            'failedSmsCount',
            'smsTypes'
        ));
    }
}
