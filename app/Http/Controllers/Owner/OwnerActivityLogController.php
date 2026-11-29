<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Services\Audit\TenantAuditService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerActivityLogController extends Controller
{
    /**
     * Display a listing of all tenant activity and audit logs.
     */
    public function index(Request $request)
    {
        $logs = $this->filteredQuery($request)->latest()->orderByDesc('id')
            ->paginate($request->integer('per_page', 20))->withQueryString();
        $totalLogsCount = TenantActivityLog::count();
        $todayLogsCount = TenantActivityLog::whereDate('created_at', today())->count();
        $tenants = Tenant::orderBy('name')->get();

        return view('owner.activity_logs.index', compact('logs', 'tenants', 'totalLogsCount', 'todayLogsCount'));
    }

    private function filteredQuery(Request $request): Builder
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'event_type' => ['nullable', 'string', 'max:80'],
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'per_page' => ['nullable', 'integer', 'in:15,20,30,50,100'],
        ]);
        $query = TenantActivityLog::with('tenant');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('actor_name', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhereHas('tenant', function ($t) use ($search) {
                      $t->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('event_type')) {
            $query->where('event_type', $request->event_type);
        }

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->tenant_id);
        }

        return $query;
    }

    public function export(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $query = $this->filteredQuery($request);

        return response()->streamDownload(function () use ($query): void {
            $stream = fopen('php://output', 'wb');
            try {
                fputcsv($stream, ['ID', 'Event', 'Description', 'Tenant', 'Actor', 'Actor type', 'IP address', 'Timestamp'], escape: '');
                foreach ($query->lazyByIdDesc(500) as $log) {
                    $row = [$log->id, $log->event_type, $log->description, $log->tenant?->name, $log->actor_name, $log->actor_type, $log->ip_address, $log->created_at?->toIso8601String()];
                    $safe = array_map(static function ($value): string {
                        $value = (string) $value;
                        return preg_match('/^(?:\s*[=+@-]|[\r\n\t])/', $value) ? "'".$value : $value;
                    }, $row);
                    fputcsv($stream, $safe, escape: '');
                }
            } finally {
                fclose($stream);
            }
        }, 'activity-logs.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    public function clear(): \Illuminate\Http\RedirectResponse
    {
        $deleted = DB::transaction(function (): int {
            $count = TenantActivityLog::where('event_type', '!=', 'activity_logs_cleared')->delete();
            app(TenantAuditService::class)->log(null, 'activity_logs_cleared', 'Cleared activity logs.', [
                'deleted_count' => $count,
            ]);

            return $count;
        });

        return back()->with('success', "{$deleted} activity log records cleared successfully.");
    }
}
