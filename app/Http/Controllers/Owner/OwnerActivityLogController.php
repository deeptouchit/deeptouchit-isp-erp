<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Services\Audit\TenantAuditService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OwnerActivityLogController extends Controller
{
    /**
     * Display a listing of all tenant and platform activity/audit logs.
     */
    public function index(Request $request)
    {
        $allowedPerPage = [15, 20, 30, 50, 100, 250, 500];
        $requestedPerPage = (int) $request->input('per_page', 20);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : 20;

        $logs = $this->filteredQuery($request)
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $totalLogsCount = TenantActivityLog::count();
        $todayLogsCount = TenantActivityLog::whereDate('created_at', today())->count();
        $platformLogsCount = TenantActivityLog::whereNull('tenant_id')->count();

        $eventTypes = TenantActivityLog::query()
            ->whereNotNull('event_type')
            ->where('event_type', '!=', '')
            ->distinct()
            ->orderBy('event_type')
            ->pluck('event_type');

        $actorTypes = TenantActivityLog::query()
            ->whereNotNull('actor_type')
            ->where('actor_type', '!=', '')
            ->distinct()
            ->orderBy('actor_type')
            ->pluck('actor_type');

        $systemUserActorTypes = [
            'owner',
            'admin',
            'tenant',
            'tenant_admin',
            'staff',
            'reseller',
            \App\Models\User::class,
        ];

        $actorNames = TenantActivityLog::query()
            ->whereIn('actor_type', $systemUserActorTypes)
            ->whereNotNull('actor_name')
            ->where('actor_name', '!=', '')
            ->distinct()
            ->orderBy('actor_name')
            ->pluck('actor_name');

        $tenants = Tenant::query()
            ->select('id', 'name', 'company_name')
            ->orderByRaw('COALESCE(NULLIF(company_name, ""), name)')
            ->get();

        return view('owner.activity_logs.index', compact(
            'logs',
            'tenants',
            'eventTypes',
            'actorTypes',
            'actorNames',
            'totalLogsCount',
            'todayLogsCount',
            'platformLogsCount'
        ));
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = TenantActivityLog::with('tenant');

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('event_type', 'like', "%{$search}%")
                    ->orWhere('actor_name', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('tenant', function (Builder $t) use ($search) {
                        $t->where('company_name', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        $eventType = trim((string) $request->input('event_type', ''));
        if ($eventType !== '') {
            $query->where('event_type', $eventType);
        }

        $actorType = trim((string) $request->input('actor_type', ''));
        if ($actorType !== '') {
            $query->where('actor_type', $actorType);
        }

        $actorName = trim((string) $request->input('actor_name', ''));
        if ($actorName !== '') {
            $query->where('actor_name', $actorName);
        }

        $tenantId = trim((string) $request->input('tenant_id', ''));
        if ($tenantId === 'system') {
            $query->whereNull('tenant_id');
        } elseif ($tenantId !== '' && ctype_digit($tenantId)) {
            $query->where('tenant_id', (int) $tenantId);
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        if ($startDate) {
            try {
                $query->where('created_at', '>=', Carbon::parse($startDate)->startOfDay());
            } catch (\Throwable) {
                // Ignore malformed date input
            }
        }
        if ($endDate) {
            try {
                $query->where('created_at', '<=', Carbon::parse($endDate)->endOfDay());
            } catch (\Throwable) {
                // Ignore malformed date input
            }
        }

        return $query;
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filteredQuery($request);

        app(TenantAuditService::class)->log(
            null,
            'owner_activity_logs_exported',
            'Owner exported activity logs CSV.',
            [
                'event_type' => $request->input('event_type'),
                'actor_type' => $request->input('actor_type'),
                'actor_name' => $request->input('actor_name'),
                'tenant_id' => $request->input('tenant_id'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
            ]
        );

        return response()->streamDownload(function () use ($query): void {
            $stream = fopen('php://output', 'wb');
            try {
                fputcsv($stream, ['ID', 'Event', 'Description', 'Tenant', 'Actor', 'Actor Type', 'IP Address', 'Timestamp'], escape: '');
                foreach ($query->lazyByIdDesc(500) as $log) {
                    $row = [
                        $log->id,
                        $log->event_type,
                        $log->description,
                        $log->tenant ? ($log->tenant->company_name ?: $log->tenant->name) : 'System Platform',
                        $log->actor_name,
                        $log->actor_type,
                        $log->ip_address,
                        $log->created_at?->toIso8601String(),
                    ];
                    $safe = array_map(static function ($value): string {
                        $value = (string) ($value ?? '');
                        return preg_match('/^(?:\s*[=+@-]|[\r\n\t])/', $value) ? "'" . $value : $value;
                    }, $row);
                    fputcsv($stream, $safe, escape: '');
                }
            } finally {
                fclose($stream);
            }
        }, 'activity-logs-' . now()->format('Y-m-d-His') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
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
