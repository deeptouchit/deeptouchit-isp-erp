<?php

namespace App\Http\Controllers\Tenant\Settings;

use App\Http\Controllers\Controller;
use App\Models\SmsLog;
use App\Models\WhatsAppLog;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantMessageLogController extends Controller
{
    public function smsLogs(Request $request): View
    {
        $tenant = TenantContext::getTenant();
        abort_unless($tenant, 403);

        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $baseQuery = SmsLog::where('tenant_id', $tenant->id);

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'sent' => (clone $baseQuery)->whereIn('status', ['sent', 'delivered'])->count(),
            'failed' => (clone $baseQuery)->where('status', 'failed')->count(),
            'parts' => (int) (clone $baseQuery)->whereIn('status', ['sent', 'delivered'])->sum('parts_count'),
        ];

        $query = (clone $baseQuery)
            ->select(['id', 'tenant_id', 'recipient_phone', 'sender_id', 'sms_type', 'message_body', 'character_count', 'parts_count', 'status', 'error_message', 'created_at'])
            ->latest('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('recipient_phone', 'like', "%{$search}%")
                    ->orWhere('sms_type', 'like', "%{$search}%")
                    ->orWhere('message_body', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && in_array($request->input('status'), ['sent', 'delivered', 'failed', 'pending'], true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $logs = $query->paginate($perPage)->withQueryString();

        return view('tenant.settings.sms_logs', compact('tenant', 'stats', 'logs', 'perPage'));
    }

    public function whatsappLogs(Request $request): View
    {
        $tenant = TenantContext::getTenant();
        abort_unless($tenant, 403);

        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $baseQuery = WhatsAppLog::where('tenant_id', $tenant->id);

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'sent' => (clone $baseQuery)->where('status', 'sent')->count(),
            'failed' => (clone $baseQuery)->where('status', 'failed')->count(),
            'skipped' => (clone $baseQuery)->where('status', 'skipped')->count(),
        ];

        $eventTypes = (clone $baseQuery)->distinct()->orderBy('event_type')->pluck('event_type');

        $query = (clone $baseQuery)
            ->with('customer:id,customer_id,name')
            ->latest('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('phone', 'like', "%{$search}%")
                    ->orWhere('event_type', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && in_array($request->input('status'), ['sent', 'failed', 'skipped', 'queued'], true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('event_type')) {
            $query->where('event_type', (string) $request->input('event_type'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $logs = $query->paginate($perPage)->withQueryString();

        return view('tenant.settings.whatsapp_logs', compact('tenant', 'stats', 'eventTypes', 'logs', 'perPage'));
    }
}
