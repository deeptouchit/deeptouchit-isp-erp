<?php

namespace App\Http\Controllers\Tenant\Settings;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppLog;
use App\Services\Tenancy\TenantContext;
use App\Services\WhatsApp\WhatsAppGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantWhatsAppController extends Controller
{
    public function index(Request $request, WhatsAppGatewayService $gateway): View
    {
        $tenant = TenantContext::getTenant();
        abort_unless($tenant, 403);

        $planAllowed = $gateway->isPlanAllowed($tenant);
        $setting = $gateway->settingFor($tenant);
        $effectiveLimit = $gateway->effectiveDailyLimit($tenant, $setting);
        $sentToday = $gateway->sentTodayCount($tenant->id);
        $gatewayConfigured = $gateway->isConfigured();

        $liveStatus = $gatewayConfigured ? $gateway->status($tenant) : [
            'ok' => false,
            'status' => $setting->status,
            'connectedPhone' => $setting->connected_phone,
            'qrAvailable' => false,
            'error' => __('WhatsApp gateway service is not configured yet.'),
        ];

        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $logsQuery = WhatsAppLog::with('customer:id,customer_id,name')
            ->where('tenant_id', $tenant->id)
            ->latest('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $logsQuery->where(function ($q) use ($search) {
                $q->where('phone', 'like', "%{$search}%")
                    ->orWhere('event_type', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && in_array($request->input('status'), ['sent', 'failed', 'skipped', 'queued'], true)) {
            $logsQuery->where('status', $request->input('status'));
        }

        $logs = $logsQuery->paginate($perPage)->withQueryString();

        return view('tenant.settings.whatsapp', compact(
            'tenant',
            'planAllowed',
            'setting',
            'effectiveLimit',
            'sentToday',
            'gatewayConfigured',
            'liveStatus',
            'logs',
            'perPage'
        ));
    }

    public function updateSettings(Request $request, WhatsAppGatewayService $gateway): RedirectResponse
    {
        $tenant = TenantContext::getTenant();
        abort_unless($tenant, 403);

        if (! $gateway->isPlanAllowed($tenant)) {
            return back()->with('error', __('WhatsApp Gateway is not enabled on your current plan.'));
        }

        $validated = $request->validate([
            'daily_limit' => ['required', 'integer', 'min:1', 'max:500'],
            'delay_min_sec' => ['required', 'integer', 'min:1', 'max:30'],
            'delay_max_sec' => ['required', 'integer', 'gte:delay_min_sec', 'max:60'],
        ]);

        $setting = $gateway->settingFor($tenant);
        $planLimit = (int) ($tenant->plan?->whatsapp_daily_limit ?? 0);
        $dailyLimit = $planLimit > 0 ? min((int) $validated['daily_limit'], $planLimit) : (int) $validated['daily_limit'];

        $setting->forceFill([
            'is_enabled' => $request->boolean('is_enabled'),
            'daily_limit' => $dailyLimit,
            'delay_min_sec' => (int) $validated['delay_min_sec'],
            'delay_max_sec' => (int) $validated['delay_max_sec'],
        ])->save();

        return back()->with('success', __('WhatsApp settings updated successfully.'));
    }

    public function connect(WhatsAppGatewayService $gateway): JsonResponse
    {
        $tenant = TenantContext::getTenant();
        abort_unless($tenant, 403);

        $result = $gateway->connect($tenant);

        return response()->json($result, ! empty($result['ok']) ? 200 : 422);
    }

    public function qr(WhatsAppGatewayService $gateway): JsonResponse
    {
        $tenant = TenantContext::getTenant();
        abort_unless($tenant, 403);

        $result = $gateway->qr($tenant);

        return response()->json($result, ! empty($result['ok']) ? 200 : 422);
    }

    public function status(WhatsAppGatewayService $gateway): JsonResponse
    {
        $tenant = TenantContext::getTenant();
        abort_unless($tenant, 403);

        $result = $gateway->status($tenant);

        return response()->json($result, 200);
    }

    public function disconnect(WhatsAppGatewayService $gateway): JsonResponse
    {
        $tenant = TenantContext::getTenant();
        abort_unless($tenant, 403);

        $result = $gateway->disconnect($tenant);

        return response()->json($result, ! empty($result['ok']) ? 200 : 422);
    }

    public function sendTest(Request $request, WhatsAppGatewayService $gateway): RedirectResponse
    {
        $tenant = TenantContext::getTenant();
        abort_unless($tenant, 403);

        $validated = $request->validate([
            'test_phone' => ['required', 'string', 'min:10', 'max:20'],
            'test_message' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        $result = $gateway->sendNow(
            $tenant,
            $validated['test_phone'],
            $validated['test_message'],
            'test',
            null,
            true
        );

        if (! empty($result['ok'])) {
            return back()->with('success', __('Test WhatsApp message sent successfully.'));
        }

        return back()->with('error', $result['error'] ?? __('Failed to send test WhatsApp message.'));
    }
}
