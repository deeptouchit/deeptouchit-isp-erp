<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantWhatsAppSetting;
use App\Models\WhatsAppLog;
use App\Services\Audit\TenantAuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerWhatsAppLogController extends Controller
{
    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:whatsapp_logs,id'],
        ]);

        $count = DB::transaction(function () use ($validated): int {
            $ids = WhatsAppLog::whereIn('id', $validated['ids'])->orderBy('id')->lockForUpdate()->pluck('id');
            $count = WhatsAppLog::whereIn('id', $ids)->delete();
            if ($count > 0) {
                app(TenantAuditService::class)->log(null, 'whatsapp_logs_bulk_deleted', 'Deleted selected WhatsApp logs.', [
                    'count' => $count,
                    'log_ids' => $ids->all(),
                ]);
            }

            return $count;
        });

        return back()->with('success', "{$count} WhatsApp logs deleted.");
    }

    /**
     * Display a listing of all tenant WhatsApp message delivery & error logs.
     */
    public function index(Request $request)
    {
        $allowedPerPage = [15, 20, 30, 50, 100, 250, 500];
        $requestedPerPage = (int) $request->input('per_page', 20);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 20;

        $query = WhatsAppLog::with(['tenant', 'customer']);

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('phone', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%")
                    ->orWhere('event_type', 'like', "%{$search}%")
                    ->orWhere('error_message', 'like', "%{$search}%")
                    ->orWhere('provider_message_id', 'like', "%{$search}%")
                    ->orWhereHas('tenant', function ($t) use ($search) {
                        $t->where('company_name', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        $status = trim((string) $request->input('status', ''));
        if ($status !== '') {
            $query->where('status', $status);
        }

        $eventType = trim((string) $request->input('event_type', ''));
        if ($eventType !== '') {
            $query->where('event_type', $eventType);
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

        $totalCount = WhatsAppLog::count();
        $sentCount = WhatsAppLog::whereIn('status', ['sent', 'delivered'])->count();
        $failedCount = WhatsAppLog::where('status', 'failed')->count();
        $pendingCount = WhatsAppLog::whereIn('status', ['pending', 'queued'])->count();
        $todayCount = WhatsAppLog::whereDate('created_at', today())->count();
        $connectedTenantsCount = TenantWhatsAppSetting::where('is_enabled', true)->count();

        $statuses = WhatsAppLog::query()
            ->whereNotNull('status')
            ->where('status', '!=', '')
            ->distinct()
            ->orderBy('status')
            ->pluck('status');

        $eventTypes = WhatsAppLog::query()
            ->whereNotNull('event_type')
            ->where('event_type', '!=', '')
            ->distinct()
            ->orderBy('event_type')
            ->pluck('event_type');

        $tenants = Tenant::query()
            ->select('id', 'name', 'company_name')
            ->orderByRaw('COALESCE(NULLIF(company_name, ""), name)')
            ->get();

        return view('owner.whatsapp_logs.index', compact(
            'logs',
            'tenants',
            'statuses',
            'eventTypes',
            'totalCount',
            'sentCount',
            'failedCount',
            'pendingCount',
            'todayCount',
            'connectedTenantsCount'
        ));
    }
}
