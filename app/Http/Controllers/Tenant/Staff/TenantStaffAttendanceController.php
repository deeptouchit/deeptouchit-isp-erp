<?php

namespace App\Http\Controllers\Tenant\Staff;

use App\Models\TenantActivityLog;
use App\Models\TenantReseller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantStaffAttendanceController extends TenantStaffController
{
    public function attendance(Request $request): View
    {
        $authUser = Auth::user();
        $tenant = $this->getTenant();
        $selectedDate = $request->input('date', Carbon::today()->toDateString());
        $search = $request->input('search');
        $scopeFilter = $request->input('scope'); // 'all', 'isp', 'reseller'
        $selectedResellerId = $request->input('reseller_id');
        $statusFilter = $request->input('status');
        $shiftFilter = $request->input('shift');

        $canManageAttendance = $authUser->hasPermission('staff.attendance_manage')
            || $authUser->hasPermission('staff.edit')
            || $authUser->isOwner()
            || $authUser->isIspAdmin()
            || $authUser->isResellerAdmin();
        $canExportAttendance = $authUser->hasPermission('staff.attendance_export') || $canManageAttendance;

        $canViewTeamAttendance = $canManageAttendance || $authUser->hasPermission('staff.attendance');
        $staffScope = $this->scopedDirectoryStaffQuery($authUser, $tenant->id, $canViewTeamAttendance);
        $scopedUserIds = (clone $staffScope)->select('id');

        $allResellers = TenantReseller::where('tenant_id', $tenant->id)
            ->when($authUser->isResellerUser(), fn ($q) => $q->where('id', (int) ($authUser->reseller_id ?? 0)))
            ->orderBy('name')
            ->get();
        $allStaff = (clone $staffScope)->orderBy('name')->get();

        if ($authUser->isResellerUser()) {
            $scopeFilter = 'reseller';
            $selectedResellerId = $authUser->reseller_id;
        }

        // Attendance Query (role-scoped)
        $attQuery = \App\Models\TenantStaffAttendance::where('tenant_id', $tenant->id)
            ->whereIn('user_id', $scopedUserIds)
            ->whereDate('date', $selectedDate)
            ->with(['user.reseller', 'marker']);

        if ($search) {
            $attQuery->whereHas('user', function ($uq) use ($search) {
                $uq->where('name', 'like', "%{$search}%")
                   ->orWhere('email', 'like', "%{$search}%")
                   ->orWhere('phone', 'like', "%{$search}%")
                   ->orWhere('mobile', 'like', "%{$search}%")
                   ->orWhere('staff_id', 'like', "%{$search}%")
                   ->orWhere('designation', 'like', "%{$search}%")
                   ->orWhereHas('reseller', function ($rq) use ($search) {
                       $rq->where('name', 'like', "%{$search}%")
                          ->orWhere('code', 'like', "%{$search}%");
                   });
            });
        }

        if ($scopeFilter === 'isp') {
            $attQuery->whereNull('reseller_id');
        } elseif ($scopeFilter === 'reseller') {
            $attQuery->whereNotNull('reseller_id');
        }

        if ($selectedResellerId) {
            $attQuery->where('reseller_id', $selectedResellerId);
        }

        if ($statusFilter) {
            $attQuery->where('status', $statusFilter);
        }

        if ($shiftFilter) {
            $attQuery->where('shift', $shiftFilter);
        }

        $perPage = (int)$request->input('per_page', 20);
        if (!in_array($perPage, [15, 20, 30, 50, 100])) {
            $perPage = 20;
        }

        $attendances = $attQuery->orderByDesc('punch_in_at')->paginate($perPage)->withQueryString();

        // 6 KPI Cards for Daily Attendance (role-scoped)
        $totalActiveStaff = (clone $staffScope)->where('status', 'active')->count();
        $todayAttQuery = \App\Models\TenantStaffAttendance::where('tenant_id', $tenant->id)
            ->whereIn('user_id', (clone $staffScope)->select('id'))
            ->whereDate('date', Carbon::today()->toDateString());
        $presentTodayCount = (clone $todayAttQuery)->whereIn('status', ['present', 'late', 'field_duty', 'half_day'])->count();
        $fieldDutyCount = (clone $todayAttQuery)->where('status', 'field_duty')->count();
        $lateArrivalsCount = (clone $todayAttQuery)->where('status', 'late')->count();
        $halfDayCount = (clone $todayAttQuery)->where('status', 'half_day')->count();
        $absentLeaveCount = (clone $todayAttQuery)->whereIn('status', ['absent', 'on_leave'])->count();

        // 2-Tier Filter Drawer State
        $activeMoreCount = (!empty($shiftFilter) ? 1 : 0) + (!empty($selectedResellerId) && !$authUser->isResellerUser() ? 1 : 0);
        $isMoreOpen = $activeMoreCount > 0;

        return view('tenant.staff.attendance', compact(
            'tenant',
            'selectedDate',
            'search',
            'scopeFilter',
            'selectedResellerId',
            'statusFilter',
            'shiftFilter',
            'allResellers',
            'allStaff',
            'canManageAttendance',
            'canExportAttendance',
            'attendances',
            'totalActiveStaff',
            'presentTodayCount',
            'fieldDutyCount',
            'lateArrivalsCount',
            'halfDayCount',
            'absentLeaveCount',
            'activeMoreCount',
            'isMoreOpen',
            'perPage'
        ));
    }

    /**
     * Staff Activity Audit Trail & Telemetry Stream.
     */
    public function markAttendance(Request $request): JsonResponse|RedirectResponse
    {
        $authUser = Auth::user();
        $tenant = $this->getTenant();
        $canManageAttendance = $authUser->hasPermission('staff.attendance_manage')
            || $authUser->hasPermission('staff.edit')
            || $authUser->isOwner()
            || $authUser->isIspAdmin()
            || $authUser->isResellerAdmin();

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'date' => 'required|date',
            'status' => 'required|in:present,late,field_duty,on_leave,half_day,absent',
            'punch_in_time' => 'nullable|date_format:H:i',
            'punch_out_time' => 'nullable|date_format:H:i',
            'late_reason' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:255',
        ]);

        $user = $this->scopedDirectoryStaffQuery($authUser, $tenant->id, $canManageAttendance)
            ->findOrFail($validated['user_id']);
        $dateStr = Carbon::parse($validated['date'])->toDateString();

        $punchIn = !empty($validated['punch_in_time']) ? Carbon::parse($dateStr . ' ' . $validated['punch_in_time']) : null;
        $punchOut = !empty($validated['punch_out_time']) ? Carbon::parse($dateStr . ' ' . $validated['punch_out_time']) : null;

        $duration = 0;
        if ($punchIn && $punchOut) {
            $duration = $punchIn->diffInMinutes($punchOut);
        }

        $attendance = \App\Models\TenantStaffAttendance::updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'date' => $dateStr,
            ],
            [
                'reseller_id' => $user->reseller_id,
                'shift' => $user->shift ?: 'Morning Shift (09:00 - 18:00)',
                'punch_in_at' => $punchIn,
                'punch_out_at' => $punchOut,
                'status' => $validated['status'],
                'work_duration_minutes' => $duration,
                'punch_in_ip' => $request->ip(),
                'late_reason' => $validated['late_reason'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
                'marked_by' => Auth::id(),
            ]
        );

        $statusLabels = [
            'present' => __('Present'),
            'late' => __('Late'),
            'field_duty' => __('Field Duty'),
            'on_leave' => __('On Leave'),
            'half_day' => __('Half Day'),
            'absent' => __('Absent'),
        ];
        $statusLabel = $statusLabels[$validated['status']] ?? __(ucfirst(str_replace('_', ' ', $validated['status'])));

        // Audit Trail Log
        \App\Models\TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => Auth::id() ?: $user->id,
            'actor_name' => Auth::user()?->name ?: __('System Admin'),
            'event_type' => 'ATTENDANCE_MARK',
            'description' => __("Marked attendance for ':name' as :status on :date.", [
                'name' => $user->name,
                'status' => $statusLabel,
                'date' => $dateStr,
            ]),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'target_user_id' => $user->id,
                'status' => $validated['status'],
                'date' => $dateStr,
            ],
        ]);

        $msg = __("Attendance for ':name' on :date saved successfully!", [
            'name' => $user->name,
            'date' => $dateStr,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'attendance' => $attendance->load('user'),
            ]);
        }

        return redirect()->route('tenant.staff.attendance', ['date' => $dateStr])->with('success', $msg);
    }

    /**
     * Quick Punch In / Out (for self or rapid duty change).
     */
    public function quickPunch(Request $request): JsonResponse|RedirectResponse
    {
        $tenant = $this->getTenant();
        $userId = $request->input('user_id', Auth::id());
        $user = User::where('tenant_id', $tenant->id)->findOrFail($userId);

        $today = Carbon::today()->toDateString();
        $attendance = \App\Models\TenantStaffAttendance::firstOrNew([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'date' => $today,
        ]);

        $action = 'in';

        if (!$attendance->exists || !$attendance->punch_in_at) {
            // Punch IN
            $attendance->reseller_id = $user->reseller_id;
            $attendance->shift = $user->shift ?: 'Morning Shift (09:00 - 18:00)';
            $attendance->punch_in_at = now();
            $attendance->status = 'present';
            $attendance->punch_in_ip = $request->ip();
            $attendance->punch_in_device = substr($request->userAgent() ?? 'Web Browser', 0, 190);
            $attendance->save();
            $action = 'in';
            $msg = __('Punch-IN recorded for :name at :time!', [
                'name' => $user->name,
                'time' => now()->format('h:i A'),
            ]);
        } else {
            // Punch OUT
            $attendance->punch_out_at = now();
            if ($attendance->punch_in_at) {
                $attendance->work_duration_minutes = $attendance->punch_in_at->diffInMinutes(now());
            }
            $attendance->punch_out_ip = $request->ip();
            $attendance->save();
            $action = 'out';
            $msg = __('Punch-OUT recorded for :name at :time! Total: :duration', [
                'name' => $user->name,
                'time' => now()->format('h:i A'),
                'duration' => $attendance->duration_formatted,
            ]);
        }

        // Audit Trail Log
        \App\Models\TenantActivityLog::create([
            'tenant_id' => $tenant->id,
            'actor_type' => 'App\Models\User',
            'actor_id' => $user->id,
            'actor_name' => $user->name,
            'event_type' => ($action === 'in' ? 'STAFF_PUNCH_IN' : 'STAFF_PUNCH_OUT'),
            'description' => $msg,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'action' => $action,
                'time' => now()->toIso8601String(),
                'duration' => $attendance->duration_formatted,
            ],
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'action' => $action,
                'message' => $msg,
                'attendance' => $attendance,
            ]);
        }

        return redirect()->route('tenant.staff.attendance')->with('success', $msg);
    }

    /**
     * Export Attendance Records to CSV.
     */
    public function exportAttendanceCsv(Request $request)
    {
        $authUser = Auth::user();
        $tenant = $this->getTenant();
        $date = $request->input('date', Carbon::today()->toDateString());
        $canManageAttendance = $authUser->hasPermission('staff.attendance_manage')
            || $authUser->hasPermission('staff.edit')
            || $authUser->isOwner()
            || $authUser->isIspAdmin()
            || $authUser->isResellerAdmin();
        abort_unless($authUser->hasPermission('staff.attendance_export') || $canManageAttendance, 403);

        $canViewTeamAttendance = $canManageAttendance || $authUser->hasPermission('staff.attendance');
        $staffScope = $this->scopedDirectoryStaffQuery($authUser, $tenant->id, $canViewTeamAttendance);

        $attendances = \App\Models\TenantStaffAttendance::where('tenant_id', $tenant->id)
            ->whereIn('user_id', (clone $staffScope)->select('id'))
            ->whereDate('date', $date)
            ->with(['user.reseller', 'marker'])
            ->get();

        $fileName = "attendance_report_{$tenant->company_name}_{$date}.csv";

        $headers = [
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=\"{$fileName}\"",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $columns = [
            __('Staff ID'),
            __('Employee Name'),
            __('Role'),
            __('Affiliation / Sub-ISP'),
            __('Date'),
            __('Shift'),
            __('Punch In'),
            __('Punch Out'),
            __('Duration'),
            __('Status'),
            __('IP Address'),
            __('Remarks'),
        ];

        $callback = function () use ($attendances, $columns) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // UTF-8 BOM
            fputcsv($file, $columns);

            foreach ($attendances as $att) {
                fputcsv($file, [
                    $att->user?->staff_id ?? ('STF-' . str_pad($att->user_id, 4, '0', STR_PAD_LEFT)),
                    $att->user?->name ?? __('N/A'),
                    $att->user?->role_badge['label'] ?? __(ucfirst($att->user?->role ?? '')),
                    $att->reseller ? $att->reseller->name . ' (' . $att->reseller->code . ')' : __('ISP Headquarters (Core)'),
                    $att->date?->format('Y-m-d') ?? '',
                    $att->shift ? __($att->shift) : '',
                    $att->punch_in_at ? $att->punch_in_at->format('h:i A') : '--',
                    $att->punch_out_at ? $att->punch_out_at->format('h:i A') : '--',
                    $att->duration_formatted,
                    $att->status_badge['label'] ?? __(ucfirst(str_replace('_', ' ', (string) $att->status))),
                    $att->punch_in_ip ?? '--',
                    $att->remarks ?? $att->late_reason ?? '--',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Staff Target & Commission Logs (Real-Time Collection Portfolio & Commission Matrix).
     */
}
