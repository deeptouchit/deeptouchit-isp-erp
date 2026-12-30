<?php

namespace App\Http\Controllers\Tenant\Helpdesk;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TenantFieldJob;
use App\Models\TenantResellerEscalation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantSlaAnalyticsController extends Controller
{
    protected function getTenant(): Tenant
    {
        $user = auth()->user();
        $tenant = $user?->tenant;
        if (!$tenant && $user?->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        }
        $tenantId = session('tenant_id');
        if (!$tenant && $tenantId) {
            $tenant = Tenant::find($tenantId);
        }

        if (!$tenant) {
            abort(403, __('Tenant context not found. Please log in.'));
        }

        return $tenant;
    }

    /**
     * Display 100% real, database-driven SLA & Engineering Performance Dashboard.
     */
    public function index(Request $request): View
    {
        $tenant = $this->getTenant();
        $tenantId = $tenant->id;
        $currencySymbol = $tenant->currency_symbol ?? '৳';

        $period = (string) $request->get('period', '30_days');
        $channel = (string) $request->get('channel', 'all');
        $engineerId = (string) $request->get('engineer_id', 'all');
        $grade = (string) $request->get('grade', 'all');
        $search = trim((string) $request->get('search', ''));
        $perPage = (int) $request->get('per_page', 20);
        if (!in_array($perPage, [15, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $activeMoreCount = 0;
        if ($engineerId !== 'all' && $engineerId !== '') $activeMoreCount++;
        if ($grade !== 'all' && $grade !== '') $activeMoreCount++;
        $isMoreOpen = $activeMoreCount > 0;

        $data = $this->buildSlaAnalytics($tenantId, $period, $channel);
        $engineers = $data['engineers'];
        $stats = $data['stats'];
        $categoryBreakdown = $data['categoryBreakdown'];

        $scorecardCollection = collect($data['scorecards']);
        if ($search !== '') {
            $needle = strtolower($search);
            $scorecardCollection = $scorecardCollection->filter(function ($item) use ($needle) {
                return str_contains(strtolower($item->name), $needle)
                    || str_contains(strtolower($item->role), $needle)
                    || str_contains(strtolower($item->phone), $needle);
            });
        }
        if ($engineerId !== 'all' && $engineerId !== '') {
            $scorecardCollection = $scorecardCollection->where('id', (int) $engineerId);
        }
        if ($grade !== 'all' && $grade !== '') {
            $scorecardCollection = $scorecardCollection->where('grade', $grade);
        }

        $page = max(1, (int) $request->get('page', 1));
        $paginatedScorecards = new LengthAwarePaginator(
            $scorecardCollection->forPage($page, $perPage)->values(),
            $scorecardCollection->count(),
            $perPage,
            $page,
            ['path' => route('tenant.tickets.sla-analytics'), 'query' => $request->query()]
        );

        return view('tenant.tickets.sla_analytics', compact(
            'tenant',
            'currencySymbol',
            'stats',
            'paginatedScorecards',
            'engineers',
            'categoryBreakdown',
            'period',
            'channel',
            'engineerId',
            'grade',
            'search',
            'perPage',
            'activeMoreCount',
            'isMoreOpen'
        ));
    }

    /**
     * Standalone A4 Printable SLA Attainment & Performance Audit Report (real DB metrics only).
     */
    public function printReport(Request $request): View
    {
        $tenant = $this->getTenant();
        $currencySymbol = $tenant->currency_symbol ?? '৳';
        $period = (string) $request->get('period', '30_days');
        $channel = (string) $request->get('channel', 'all');

        $data = $this->buildSlaAnalytics($tenant->id, $period, $channel);
        $stats = $data['stats'];
        $categoryBreakdown = $data['categoryBreakdown'];

        $scorecards = array_map(fn ($sc) => (object) [
            'name' => $sc->name,
            'role' => $sc->role,
            'assigned' => $sc->assigned_count,
            'resolved' => $sc->resolved_count,
            'breached' => $sc->breached_count,
            'avg_time' => $sc->resolved_count > 0 ? __(':hours h', ['hours' => $sc->avg_resolution_hours]) : '—',
            'compliance' => $sc->evaluated_count > 0 ? ($sc->compliance_rate . '%') : '—',
            'grade' => $sc->grade,
        ], $data['scorecards']);

        return view('tenant.tickets.sla_print', compact(
            'tenant',
            'currencySymbol',
            'stats',
            'scorecards',
            'categoryBreakdown',
            'period'
        ));
    }

    /**
     * Streamed CSV Export of real SLA Audit & Engineer Scorecards.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $tenant = $this->getTenant();
        $period = (string) $request->get('period', '30_days');
        $channel = (string) $request->get('channel', 'all');
        $filename = 'sla_performance_audit_' . date('Y_m_d_His') . '.csv';

        $data = $this->buildSlaAnalytics($tenant->id, $period, $channel);
        $scorecards = $data['scorecards'];

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($scorecards, $tenant) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [$tenant->company_name ?? $tenant->name]);
            fputcsv($handle, [__('SLA & ENGINEERING PERFORMANCE SCORECARD AUDIT')]);
            fputcsv($handle, [__('Generated At'), now()->translatedFormat('d-M-Y h:i:s A')]);
            fputcsv($handle, []);

            fputcsv($handle, [
                __('SL'),
                __('Staff / Engineer Name'),
                __('Role / Designation'),
                __('Tasks Assigned'),
                __('Tasks Resolved'),
                __('SLA Breached'),
                __('Avg Resolution Time (Hours)'),
                __('SLA Compliance Rate (%)'),
                __('CSAT Rating (/5.0)'),
                __('Performance Grade'),
            ]);

            foreach ($scorecards as $idx => $sc) {
                fputcsv($handle, [
                    $idx + 1,
                    $sc->name,
                    $sc->role,
                    $sc->assigned_count,
                    $sc->resolved_count,
                    $sc->breached_count,
                    $sc->avg_resolution_hours,
                    $sc->evaluated_count > 0 ? ($sc->compliance_rate . '%') : '—',
                    $sc->csat_score !== null ? $sc->csat_score : '—',
                    $sc->grade,
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Build 100% real SLA metrics, engineer scorecards, and category breakdown from database.
     *
     * @return array{
     *     engineers: \Illuminate\Support\Collection,
     *     stats: array<string, int|float>,
     *     scorecards: array<int, object>,
     *     categoryBreakdown: array<int, array<string, mixed>>
     * }
     */
    protected function buildSlaAnalytics(int $tenantId, string $period, string $channel = 'all'): array
    {
        $startDate = match ($period) {
            '7_days' => now()->subDays(7)->startOfDay(),
            '90_days' => now()->subDays(90)->startOfDay(),
            'this_month' => now()->startOfMonth(),
            'all' => null,
            default => now()->subDays(30)->startOfDay(),
        };

        $engineers = User::where('tenant_id', $tenantId)
            ->where(function ($q) {
                $q->where('role', 'like', '%tech%')
                    ->orWhere('role', 'like', '%lineman%')
                    ->orWhere('role', 'like', '%manager%')
                    ->orWhere('role', 'like', '%staff%')
                    ->orWhere('role', 'isp_admin');
            })
            ->orderBy('name')
            ->get();

        $includeTickets = in_array($channel, ['all', 'tickets'], true) && Schema::hasTable('support_tickets');
        $includeFieldJobs = in_array($channel, ['all', 'field_jobs'], true) && Schema::hasTable('tenant_field_jobs');
        $includeEscalations = in_array($channel, ['all', 'escalations'], true) && Schema::hasTable('tenant_reseller_escalations');

        $tickets = $includeTickets
            ? SupportTicket::where('tenant_id', $tenantId)
                ->when($startDate !== null, fn ($q) => $q->where('created_at', '>=', $startDate))
                ->get()
            : collect();

        $fieldJobs = $includeFieldJobs
            ? TenantFieldJob::where('tenant_id', $tenantId)
                ->when($startDate !== null, fn ($q) => $q->where('created_at', '>=', $startDate))
                ->get()
            : collect();

        $escalations = $includeEscalations
            ? TenantResellerEscalation::where('tenant_id', $tenantId)
                ->when($startDate !== null, fn ($q) => $q->where('created_at', '>=', $startDate))
                ->get()
            : collect();

        $breachedCount = 0;
        $withinSlaCount = 0;
        $totalResolutionMinutes = 0;
        $resolvedCountWithDuration = 0;
        $resolvedTickets = 0;
        $resolvedFieldJobs = 0;
        $resolvedEscalations = 0;

        $categoryStats = [];
        $recordCategory = function (string $key, string $label, int $targetMinutes, ?int $durationMinutes) use (&$categoryStats): void {
            if (!isset($categoryStats[$key])) {
                $categoryStats[$key] = [
                    'name' => $label,
                    'target_minutes' => $targetMinutes,
                    'total_minutes' => 0,
                    'evaluated' => 0,
                    'on_time' => 0,
                ];
            }
            if ($durationMinutes !== null) {
                $categoryStats[$key]['evaluated']++;
                $categoryStats[$key]['total_minutes'] += $durationMinutes;
                if ($durationMinutes <= $targetMinutes) {
                    $categoryStats[$key]['on_time']++;
                }
            }
        };

        $engStats = [];
        foreach ($engineers as $eng) {
            $engStats[$eng->id] = [
                'assigned' => 0,
                'resolved' => 0,
                'evaluated' => 0,
                'breached' => 0,
                'total_minutes' => 0,
            ];
        }

        // Tickets evaluation
        $ticketIdsForFrt = [];
        $fcrResolvedCount = 0;
        $fcrTotalResolved = 0;

        foreach ($tickets as $t) {
            $isResolved = in_array(strtolower((string) $t->status), ['resolved', 'closed', 'answered'], true);
            if ($isResolved) {
                $resolvedTickets++;
                $ticketIdsForFrt[] = $t->id;
            }

            $targetMinutes = $this->ticketTargetMinutes((string) ($t->priority ?? 'normal'));
            $dept = trim((string) ($t->department ?: 'general'));
            $duration = null;

            if ($t->resolved_at && $t->created_at) {
                $duration = max(0, Carbon::parse($t->created_at)->diffInMinutes(Carbon::parse($t->resolved_at)));
                $totalResolutionMinutes += $duration;
                $resolvedCountWithDuration++;
                if ($duration > $targetMinutes) {
                    $breachedCount++;
                } else {
                    $withinSlaCount++;
                }
            }

            $recordCategory(
                'ticket:' . strtolower($dept),
                __('Ticket — :dept', ['dept' => ucwords(str_replace('_', ' ', $dept))]),
                $targetMinutes,
                $duration
            );
        }

        // Real Avg First Response Time (FRT) & FCR from ticket_replies (if table & tickets exist)
        $avgFrtMinutes = 0;
        $fcrRate = 0.0;
        if ($tickets->isNotEmpty() && Schema::hasTable('ticket_replies')) {
            $ticketCreatedMap = $tickets->pluck('created_at', 'id');
            $replyRows = DB::table('ticket_replies')
                ->whereIn('ticket_id', $tickets->pluck('id')->all())
                ->orderBy('created_at')
                ->get(['ticket_id', 'user_id', 'created_at']);

            $firstReplyByTicket = [];
            $replyCountByTicket = [];
            foreach ($replyRows as $r) {
                $tid = (int) $r->ticket_id;
                $replyCountByTicket[$tid] = ($replyCountByTicket[$tid] ?? 0) + 1;
                if (!isset($firstReplyByTicket[$tid]) && $r->created_at) {
                    $firstReplyByTicket[$tid] = $r->created_at;
                }
            }

            $frtSum = 0;
            $frtCount = 0;
            foreach ($firstReplyByTicket as $tid => $repliedAt) {
                $createdAt = $ticketCreatedMap->get($tid);
                if ($createdAt) {
                    $frtSum += max(0, Carbon::parse($createdAt)->diffInMinutes(Carbon::parse($repliedAt)));
                    $frtCount++;
                }
            }
            if ($frtCount > 0) {
                $avgFrtMinutes = (int) round($frtSum / $frtCount);
            }

            foreach ($ticketIdsForFrt as $tid) {
                $fcrTotalResolved++;
                if (($replyCountByTicket[$tid] ?? 0) <= 1) {
                    $fcrResolvedCount++;
                }
            }
            if ($fcrTotalResolved > 0) {
                $fcrRate = round(($fcrResolvedCount / $fcrTotalResolved) * 100, 1);
            }
        }

        // Field Jobs evaluation
        foreach ($fieldJobs as $f) {
            $isDone = strtolower((string) $f->status) === 'completed';
            if ($isDone) {
                $resolvedFieldJobs++;
            }

            $targetMinutes = $this->fieldJobTargetMinutes((string) ($f->priority ?? 'normal'));
            $duration = null;
            if ($f->completed_at && $f->created_at) {
                $duration = max(0, Carbon::parse($f->created_at)->diffInMinutes(Carbon::parse($f->completed_at)));
                $totalResolutionMinutes += $duration;
                $resolvedCountWithDuration++;
                if ($duration > $targetMinutes) {
                    $breachedCount++;
                } else {
                    $withinSlaCount++;
                }
            }

            $jobType = trim((string) ($f->job_type ?? $f->type ?? 'field_job'));
            $recordCategory(
                'field:' . strtolower($jobType),
                __('Field Job — :type', ['type' => ucwords(str_replace('_', ' ', $jobType))]),
                $targetMinutes,
                $duration
            );

            $assignedId = $f->assigned_to ? (int) $f->assigned_to : null;
            if ($assignedId !== null && isset($engStats[$assignedId])) {
                $engStats[$assignedId]['assigned']++;
                if ($isDone) {
                    $engStats[$assignedId]['resolved']++;
                }
                if ($duration !== null) {
                    $engStats[$assignedId]['evaluated']++;
                    $engStats[$assignedId]['total_minutes'] += $duration;
                    if ($duration > $targetMinutes) {
                        $engStats[$assignedId]['breached']++;
                    }
                }
            }
        }

        // Escalations evaluation
        foreach ($escalations as $e) {
            $isDone = in_array(strtolower((string) $e->status), ['resolved', 'closed'], true);
            if ($isDone) {
                $resolvedEscalations++;
            }

            $targetMinutes = $this->escalationTargetMinutes((string) ($e->impact_level ?? 'medium'));
            $duration = null;
            if ($e->resolved_at && $e->created_at) {
                $duration = max(0, Carbon::parse($e->created_at)->diffInMinutes(Carbon::parse($e->resolved_at)));
                $totalResolutionMinutes += $duration;
                $resolvedCountWithDuration++;
                if ($duration > $targetMinutes) {
                    $breachedCount++;
                } else {
                    $withinSlaCount++;
                }
            }

            $impact = trim((string) ($e->impact_level ?: 'medium'));
            $recordCategory(
                'esc:' . strtolower($impact),
                __('Escalation — :level', ['level' => ucwords(str_replace('_', ' ', $impact))]),
                $targetMinutes,
                $duration
            );

            $assignedId = $e->assigned_engineer_id ? (int) $e->assigned_engineer_id : null;
            if ($assignedId !== null && isset($engStats[$assignedId])) {
                $engStats[$assignedId]['assigned']++;
                if ($isDone) {
                    $engStats[$assignedId]['resolved']++;
                }
                if ($duration !== null) {
                    $engStats[$assignedId]['evaluated']++;
                    $engStats[$assignedId]['total_minutes'] += $duration;
                    if ($duration > $targetMinutes) {
                        $engStats[$assignedId]['breached']++;
                    }
                }
            }
        }

        $totalEvaluated = $withinSlaCount + $breachedCount;
        $slaComplianceRate = $totalEvaluated > 0 ? round(($withinSlaCount / $totalEvaluated) * 100, 1) : 0.0;
        $avgMttrHours = $resolvedCountWithDuration > 0 ? round(($totalResolutionMinutes / $resolvedCountWithDuration) / 60, 1) : 0.0;
        $resolvedCombined = $resolvedTickets + $resolvedFieldJobs + $resolvedEscalations;

        $stats = [
            'compliance_rate' => $slaComplianceRate,
            'avg_frt' => $avgFrtMinutes,
            'avg_mttr' => $avgMttrHours,
            'breached_count' => $breachedCount,
            'total_resolved' => $resolvedCombined,
            'fcr_rate' => $fcrRate,
        ];

        $scorecards = [];
        foreach ($engineers as $eng) {
            $es = $engStats[$eng->id];
            $onTime = max(0, $es['evaluated'] - $es['breached']);
            $compliance = $es['evaluated'] > 0 ? round(($onTime / $es['evaluated']) * 100, 1) : 0.0;
            $avgHours = $es['evaluated'] > 0 ? round(($es['total_minutes'] / $es['evaluated']) / 60, 1) : 0.0;

            $grade = $es['evaluated'] === 0
                ? '—'
                : ($compliance >= 95 ? 'A+' : ($compliance >= 90 ? 'A' : ($compliance >= 80 ? 'B+' : 'C')));

            $scorecards[] = (object) [
                'id' => $eng->id,
                'name' => $eng->name,
                'phone' => $eng->phone ?: '—',
                'role' => $eng->role ? __(ucwords(str_replace('_', ' ', $eng->role))) : __('Field Engineer'),
                'assigned_count' => $es['assigned'],
                'resolved_count' => $es['resolved'],
                'evaluated_count' => $es['evaluated'],
                'breached_count' => $es['breached'],
                'avg_resolution_hours' => $avgHours,
                'compliance_rate' => $compliance,
                'csat_score' => null,
                'grade' => $grade,
            ];
        }

        $categoryBreakdown = [];
        foreach ($categoryStats as $cs) {
            $avgHrs = $cs['evaluated'] > 0 ? round(($cs['total_minutes'] / $cs['evaluated']) / 60, 1) : 0.0;
            $targetHrs = round($cs['target_minutes'] / 60, 1);
            $slaPct = $cs['evaluated'] > 0 ? round(($cs['on_time'] / $cs['evaluated']) * 100, 1) : 0.0;
            $status = $slaPct >= 95 ? 'Good' : 'Attention';

            $categoryBreakdown[] = [
                'name' => $cs['name'],
                'target' => __(':hours Hours', ['hours' => number_format($targetHrs, 1)]),
                'actual' => $cs['evaluated'] > 0 ? __(':hours Hours', ['hours' => number_format($avgHrs, 1)]) : '—',
                'sla_pct' => $slaPct,
                'status' => $status,
                'status_label' => __($status),
            ];
        }

        return [
            'engineers' => $engineers,
            'stats' => $stats,
            'scorecards' => $scorecards,
            'categoryBreakdown' => $categoryBreakdown,
        ];
    }

    private function ticketTargetMinutes(string $priority): int
    {
        return match (strtolower($priority)) {
            'urgent' => 120,
            'high' => 240,
            'low' => 1440,
            default => 720,
        };
    }

    private function fieldJobTargetMinutes(string $priority): int
    {
        return match (strtolower($priority)) {
            'urgent' => 180,
            'high' => 240,
            'low' => 1440,
            default => 480,
        };
    }

    private function escalationTargetMinutes(string $impactLevel): int
    {
        return match (strtolower($impactLevel)) {
            'critical_outage' => 120,
            'high_degraded' => 240,
            'low_inquiry' => 1440,
            default => 480,
        };
    }
}
