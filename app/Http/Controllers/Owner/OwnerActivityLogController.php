<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantActivityLog;
use Illuminate\Http\Request;

class OwnerActivityLogController extends Controller
{
    /**
     * Display a listing of all tenant activity and audit logs.
     */
    public function index(Request $request)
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

        $logs = $query->latest()->paginate($request->integer('per_page', 20))->withQueryString();

        $totalLogsCount = TenantActivityLog::count();
        $todayLogsCount = TenantActivityLog::whereDate('created_at', today())->count();
        $tenants = Tenant::orderBy('name')->get();

        return view('owner.activity_logs.index', compact(
            'logs',
            'tenants',
            'totalLogsCount',
            'todayLogsCount'
        ));
    }

    public function clear(): \Illuminate\Http\RedirectResponse
    {
        $deleted = TenantActivityLog::query()->delete();

        return back()->with('success', "{$deleted} activity log records cleared successfully.");
    }
}
