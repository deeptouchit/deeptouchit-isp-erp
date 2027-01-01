<?php

namespace App\Http\Controllers\Tenant\Support;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantSupportAutoReplySetting;
use App\Services\Support\LiveChatAutoReplyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TenantSupportAutoReplyController extends Controller
{
    protected function getTenant(): Tenant
    {
        $user = auth()->user();
        abort_if($user?->reseller_id !== null, 403, __('Reseller accounts cannot access ISP Live Chat Auto-Reply settings.'));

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

    protected function autoReplyPermissions(): array
    {
        $user = auth()->user();

        return [
            'canManage' => (bool) ($user && $user->hasPermission('support.auto_reply_manage')),
            'canTest' => (bool) ($user && $user->hasPermission('support.auto_reply_test')),
        ];
    }

    public function index(): View
    {
        $tenant = $this->getTenant();
        $setting = Schema::hasTable('tenant_support_auto_reply_settings')
            ? TenantSupportAutoReplySetting::firstOrNew(['tenant_id' => $tenant->id])
            : new TenantSupportAutoReplySetting(['tenant_id' => $tenant->id]);

        $hasApiKey = filled($setting->ai_api_key);
        $todayUsage = $setting->exists ? $setting->getTodayAiUsage() : 0;

        $keywordRules = is_array($setting->keyword_rules) ? array_values($setting->keyword_rules) : [];
        $autoReplyPermissions = $this->autoReplyPermissions();

        return view('tenant.tickets.auto_reply', compact(
            'tenant',
            'setting',
            'hasApiKey',
            'todayUsage',
            'keywordRules',
            'autoReplyPermissions'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $this->getTenant();

        if (! Schema::hasTable('tenant_support_auto_reply_settings')) {
            return back()->with('error', __('Auto-reply table is not migrated yet. Please run migrations.'));
        }

        $validated = $request->validate([
            'welcome_message' => ['nullable', 'string', 'max:1500'],
            'office_start' => ['required', 'date_format:H:i'],
            'office_end' => ['required', 'date_format:H:i'],
            'off_hours_message' => ['nullable', 'string', 'max:1500'],
            'fallback_message' => ['nullable', 'string', 'max:1500'],
            'ai_provider' => ['required', Rule::in(['gemini', 'groq'])],
            'ai_model' => ['nullable', 'string', 'max:64'],
            'ai_api_key' => ['nullable', 'string', 'max:255'],
            'ai_system_prompt' => ['nullable', 'string', 'max:2000'],
            'ai_daily_limit' => ['required', 'integer', 'min:1', 'max:5000'],
            'keyword_rules' => ['nullable', 'array', 'max:30'],
            'keyword_rules.*.keywords' => ['nullable', 'string', 'max:255'],
            'keyword_rules.*.reply' => ['nullable', 'string', 'max:1500'],
            'whatsapp_forward_numbers' => ['nullable', 'string', 'max:500'],
        ]);

        $setting = TenantSupportAutoReplySetting::firstOrNew(['tenant_id' => $tenant->id]);

        $cleanRules = [];
        foreach (($validated['keyword_rules'] ?? []) as $rule) {
            $keywords = trim((string) ($rule['keywords'] ?? ''));
            $reply = trim((string) ($rule['reply'] ?? ''));
            if ($keywords !== '' && $reply !== '') {
                $cleanRules[] = [
                    'keywords' => $keywords,
                    'reply' => $reply,
                ];
            }
        }

        $setting->fill([
            'is_enabled' => $request->boolean('is_enabled'),
            'welcome_enabled' => $request->boolean('welcome_enabled'),
            'welcome_message' => $validated['welcome_message'] ?? null,
            'off_hours_enabled' => $request->boolean('off_hours_enabled'),
            'office_start' => $validated['office_start'],
            'office_end' => $validated['office_end'],
            'off_hours_message' => $validated['off_hours_message'] ?? null,
            'keyword_enabled' => $request->boolean('keyword_enabled'),
            'keyword_rules' => $cleanRules,
            'ai_enabled' => $request->boolean('ai_enabled'),
            'ai_provider' => $validated['ai_provider'],
            'ai_model' => trim((string) ($validated['ai_model'] ?? '')) ?: null,
            'ai_system_prompt' => $validated['ai_system_prompt'] ?? null,
            'ai_daily_limit' => (int) $validated['ai_daily_limit'],
            'stop_after_staff_reply' => $request->boolean('stop_after_staff_reply'),
            'whatsapp_forward_enabled' => $request->boolean('whatsapp_forward_enabled'),
            'whatsapp_forward_numbers' => trim((string) ($validated['whatsapp_forward_numbers'] ?? '')) ?: null,
            'whatsapp_forward_off_hours_only' => $request->boolean('whatsapp_forward_off_hours_only'),
            'fallback_message' => $validated['fallback_message'] ?? null,
        ]);

        // Keep existing encrypted API key when the field is left blank on save
        if ($request->boolean('clear_ai_api_key')) {
            $setting->ai_api_key = null;
        } elseif (filled($validated['ai_api_key'] ?? null)) {
            $setting->ai_api_key = trim((string) $validated['ai_api_key']);
        }

        $setting->save();

        return back()->with('success', __('Live Chat Auto-Reply settings saved successfully.'));
    }

    public function testAi(Request $request, LiveChatAutoReplyService $service): JsonResponse
    {
        $tenant = $this->getTenant();

        $validated = $request->validate([
            'ai_provider' => ['required', Rule::in(['gemini', 'groq'])],
            'ai_model' => ['nullable', 'string', 'max:64'],
            'ai_api_key' => ['nullable', 'string', 'max:255'],
            'ai_system_prompt' => ['nullable', 'string', 'max:2000'],
            'sample_question' => ['nullable', 'string', 'max:500'],
        ]);

        $setting = Schema::hasTable('tenant_support_auto_reply_settings')
            ? TenantSupportAutoReplySetting::where('tenant_id', $tenant->id)->first()
            : null;

        $apiKey = filled($validated['ai_api_key'] ?? null)
            ? trim((string) $validated['ai_api_key'])
            : (string) ($setting?->ai_api_key ?? '');

        if ($apiKey === '') {
            return response()->json([
                'success' => false,
                'message' => __('Please enter or save an API key first.'),
            ], 422);
        }

        $result = $service->testAiConnection(
            $validated['ai_provider'],
            (string) ($validated['ai_model'] ?? ''),
            $apiKey,
            (string) ($validated['ai_system_prompt'] ?? ''),
            (string) ($validated['sample_question'] ?? ''),
            $tenant
        );

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['error'] ?? __('AI connection test failed.'),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'reply' => $result['reply'] ?? '',
            'message' => __('AI connection test succeeded.'),
        ]);
    }
}
