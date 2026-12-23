<?php

namespace App\Http\Controllers\Tenant\Settings;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantNotificationTemplate;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantSmsGatewayController extends Controller
{
    /**
     * Get Current Active Tenant Workspace
     */
    protected function getTenant(): Tenant
    {
        $user = auth()->user();
        $tenant = $user?->tenant;
        if (! $tenant && $user?->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
        }
        $tenantId = session('tenant_id');
        if (! $tenant && $tenantId) {
            $tenant = Tenant::find($tenantId);
        }

        if (! $tenant) {
            abort(403, __('Tenant context not found. Please log in.'));
        }

        return $tenant;
    }

    /**
     * Display SMS Notification Templates
     */
    public function index(): View
    {
        $tenant = $this->getTenant();
        $templates = TenantNotificationTemplate::where('tenant_id', $tenant->id)
            ->orderBy('id')
            ->get();

        return view('tenant.settings.sms_gateway', compact('tenant', 'templates'));
    }

    /**
     * Update Notification Message Template
     */
    public function updateTemplate(Request $request, $id)
    {
        $tenant = $this->getTenant();
        $template = TenantNotificationTemplate::where('tenant_id', $tenant->id)->findOrFail($id);

        $request->validate([
            'sms_body' => 'nullable|string|max:160',
            'whatsapp_body' => 'nullable|string',
        ]);

        $template->update([
            'sms_body' => $request->sms_body,
            'whatsapp_body' => $request->whatsapp_body,
            'send_sms' => $request->boolean('send_sms'),
            'send_whatsapp' => $request->boolean('send_whatsapp'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', __("Notification template ':title' updated.", ['title' => $template->title]));
    }

    /**
     * Toggle Notification Template Active Status
     */
    public function toggleTemplateStatus(Request $request, $id)
    {
        $tenant = $this->getTenant();
        $template = TenantNotificationTemplate::where('tenant_id', $tenant->id)->findOrFail($id);
        $template->update(['is_active' => ! $template->is_active]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => $template->is_active,
                'message' => $template->is_active ? __('Template activated') : __('Template paused'),
            ]);
        }

        return back()->with('success', __('Template status updated.'));
    }

    /** Send a user-entered test message using the selected tenant template. */
    public function sendTemplateTest(Request $request, $id)
    {
        $tenant = $this->getTenant();
        $template = TenantNotificationTemplate::where('tenant_id', $tenant->id)->findOrFail($id);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:/^[0-9+][0-9,\\s-]{9,20}$/'],
            'message' => ['required', 'string', 'max:160'],
        ]);

        $result = SmsService::send($validated['phone'], $validated['message'], tenantId: $tenant->id);

        if (empty($result['success'])) {
            return response()->json([
                'success' => false,
                'message' => $result['response'] ?? __('SMS provider did not confirm delivery.'),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => __('Test SMS sent using :template.', ['template' => $template->title]),
        ]);
    }

}
