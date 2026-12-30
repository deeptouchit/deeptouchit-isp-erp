<?php

namespace App\Services\Support;

use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TenantCustomer;
use App\Models\TenantSupportAutoReplySetting;
use App\Models\TicketMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LiveChatAutoReplyService
{
    public function handleNewLiveChat(Tenant $tenant, SupportTicket $ticket, ?TenantCustomer $customer = null): ?TicketMessage
    {
        $setting = $this->getSetting($tenant->id);
        if (! $setting || ! $setting->is_enabled || ! $setting->welcome_enabled) {
            return null;
        }

        if ($setting->off_hours_enabled && ! $setting->isWithinOfficeHours() && filled($setting->off_hours_message)) {
            $body = $setting->off_hours_message;
        } else {
            $body = $setting->welcome_message;
        }

        if (blank($body)) {
            return null;
        }

        return $this->storeBotMessage($ticket, $this->replacePlaceholders($body, $tenant, $customer));
    }

    /**
     * Forward newly created Live Chat or Support Ticket alerts to configured WhatsApp numbers.
     */
    public function forwardNewTicketToWhatsApp(
        Tenant $tenant,
        SupportTicket $ticket,
        ?TenantCustomer $customer,
        string $initialMessage,
        bool $isLiveChat = false
    ): void {
        $setting = $this->getSetting($tenant->id);
        if (! $setting || ! $setting->whatsapp_forward_enabled || blank($setting->whatsapp_forward_numbers)) {
            return;
        }

        if ($setting->whatsapp_forward_off_hours_only && $setting->isWithinOfficeHours()) {
            return;
        }

        $numbers = array_values(array_unique(array_filter(array_map(
            'trim',
            preg_split('/[\s,;]+/', (string) $setting->whatsapp_forward_numbers) ?: []
        ))));

        // Safety cap: max 5 recipients per new ticket
        $numbers = array_slice($numbers, 0, 5);
        if (empty($numbers)) {
            return;
        }

        $title = $isLiveChat ? 'New Live Chat' : 'New Support Ticket';
        $customerName = $customer?->name ?: __('Customer');
        $customerCode = $customer?->customer_code ?: ($customer?->id ? (string) $customer->id : '-');
        $customerPhone = $customer?->phone ?: '-';
        $messagePreview = Str::limit(trim($initialMessage), 300);
        $ticketUrl = route('tenant.tickets.show', $ticket->id);

        $lines = [
            "*{$title} #{$ticket->ticket_number}*",
            "Customer: {$customerName} ({$customerCode})",
            "Mobile: {$customerPhone}",
            "Subject: {$ticket->subject}",
            "Message: {$messagePreview}",
            "Open: {$ticketUrl}",
        ];
        $payloadText = implode("\n", $lines);

        $wa = app(\App\Services\WhatsApp\WhatsAppGatewayService::class);
        foreach ($numbers as $phone) {
            try {
                $wa->sendNow($tenant, $phone, $payloadText, 'support_forward', $customer?->id, false);
            } catch (\Throwable $e) {
                Log::warning('Support WhatsApp forward failed', [
                    'tenant_id' => $tenant->id,
                    'ticket_id' => $ticket->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }

    public function handleCustomerReply(
        Tenant $tenant,
        SupportTicket $ticket,
        string $customerMessage,
        ?TenantCustomer $customer = null
    ): ?TicketMessage {
        $setting = $this->getSetting($tenant->id);
        if (! $setting || ! $setting->is_enabled) {
            return null;
        }

        $trimmed = trim($customerMessage);
        if ($trimmed === '') {
            return null;
        }

        // Stop auto-reply once a human staff member has replied on this ticket
        if ($setting->stop_after_staff_reply && $this->hasStaffReplied($ticket)) {
            return null;
        }

        // Step 1: Keyword / FAQ matching (zero API cost, instant)
        if ($setting->keyword_enabled) {
            $keywordReply = $this->matchKeywordRule($setting, $trimmed);
            if ($keywordReply !== null) {
                return $this->storeBotMessage($ticket, $this->replacePlaceholders($keywordReply, $tenant, $customer));
            }
        }

        // Step 2: AI Reply (Gemini / Groq Free Tier) with privacy-safe context
        if ($setting->canUseAiToday()) {
            $aiReply = $this->generateAiReply($setting, $tenant, $ticket, $trimmed, $customer);
            if ($aiReply !== null) {
                $setting->incrementAiUsage();

                return $this->storeBotMessage($ticket, $aiReply);
            }
        }

        // Step 3: Safe fallback (only if previous non-customer message wasn't already a bot fallback)
        if (filled($setting->fallback_message) && ! $this->hasRecentBotMessage($ticket)) {
            return $this->storeBotMessage(
                $ticket,
                $this->replacePlaceholders($setting->fallback_message, $tenant, $customer)
            );
        }

        return null;
    }

    /**
     * Test AI provider connectivity using the saved or provided API key.
     *
     * @return array{success: bool, reply?: string, error?: string}
     */
    public function testAiConnection(
        string $provider,
        string $model,
        string $apiKey,
        string $systemPrompt,
        string $sampleQuestion,
        Tenant $tenant
    ): array {
        $prompt = trim($sampleQuestion) !== '' ? trim($sampleQuestion) : 'আমার ইন্টারনেট বিল কত এবং কখন মেয়াদ শেষ হবে?';
        $fullSystem = $this->buildSystemInstruction($tenant, $systemPrompt, null);

        return $this->callProvider($provider, $model, $apiKey, $fullSystem, $prompt);
    }

    protected function getSetting(int $tenantId): ?TenantSupportAutoReplySetting
    {
        if (! Schema::hasTable('tenant_support_auto_reply_settings')) {
            return null;
        }

        return TenantSupportAutoReplySetting::where('tenant_id', $tenantId)->first();
    }

    protected function hasStaffReplied(SupportTicket $ticket): bool
    {
        return $ticket->messages()
            ->where('is_internal_note', false)
            ->whereIn('sender_type', ['tenant', 'owner'])
            ->exists();
    }

    protected function hasRecentBotMessage(SupportTicket $ticket): bool
    {
        $recent = $ticket->messages()
            ->where('is_internal_note', false)
            ->latest('id')
            ->limit(2)
            ->pluck('sender_type');

        return $recent->contains('bot');
    }

    protected function matchKeywordRule(TenantSupportAutoReplySetting $setting, string $message): ?string
    {
        $rules = $setting->keyword_rules;
        if (! is_array($rules) || empty($rules)) {
            return null;
        }

        $haystack = mb_strtolower($message, 'UTF-8');

        foreach ($rules as $rule) {
            if (! is_array($rule)) {
                continue;
            }
            $keywordsRaw = trim((string) ($rule['keywords'] ?? ''));
            $reply = trim((string) ($rule['reply'] ?? ''));
            if ($keywordsRaw === '' || $reply === '') {
                continue;
            }

            $keywords = array_filter(array_map('trim', explode(',', $keywordsRaw)));
            foreach ($keywords as $keyword) {
                $needle = mb_strtolower($keyword, 'UTF-8');
                if ($needle !== '' && mb_strpos($haystack, $needle, 0, 'UTF-8') !== false) {
                    return $reply;
                }
            }
        }

        return null;
    }

    protected function generateAiReply(
        TenantSupportAutoReplySetting $setting,
        Tenant $tenant,
        SupportTicket $ticket,
        string $customerMessage,
        ?TenantCustomer $customer
    ): ?string {
        $provider = $setting->ai_provider ?: 'gemini';
        $model = $setting->ai_model ?: $this->defaultModelFor($provider);
        $apiKey = (string) $setting->ai_api_key;
        $systemInstruction = $this->buildSystemInstruction($tenant, (string) $setting->ai_system_prompt, $customer);

        // Include brief recent conversation context (last 6 public messages, excluding current message)
        $history = $ticket->publicMessages()
            ->latest('id')
            ->limit(6)
            ->get()
            ->reverse()
            ->map(fn (TicketMessage $msg): string => ($msg->sender_type === 'customer' ? 'Customer' : 'Support') . ': ' . Str::limit(trim($msg->message), 300))
            ->implode("\n");

        $userPrompt = $history !== ''
            ? "Recent conversation:\n{$history}\n\nLatest customer message:\n{$customerMessage}"
            : $customerMessage;

        $result = $this->callProvider($provider, $model, $apiKey, $systemInstruction, $userPrompt);

        return $result['success'] ? ($result['reply'] ?? null) : null;
    }

    /**
     * @return array{success: bool, reply?: string, error?: string}
     */
    protected function callProvider(
        string $provider,
        string $model,
        string $apiKey,
        string $systemInstruction,
        string $userPrompt
    ): array {
        $cleanModel = trim($model) !== '' ? trim($model) : $this->defaultModelFor($provider);

        try {
            if ($provider === 'groq') {
                $response = Http::timeout(10)
                    ->withToken($apiKey)
                    ->acceptJson()
                    ->post('https://api.groq.com/openai/v1/chat/completions', [
                        'model' => $cleanModel,
                        'messages' => [
                            ['role' => 'system', 'content' => $systemInstruction],
                            ['role' => 'user', 'content' => $userPrompt],
                        ],
                        'temperature' => 0.4,
                        'max_tokens' => 300,
                    ]);

                if (! $response->successful()) {
                    Log::warning('LiveChat AI (Groq) failed', ['status' => $response->status()]);

                    return [
                        'success' => false,
                        'error' => $response->json('error.message') ?: "HTTP {$response->status()}",
                    ];
                }

                $text = trim((string) $response->json('choices.0.message.content', ''));

                return $text !== ''
                    ? ['success' => true, 'reply' => Str::limit($text, 1500, '')]
                    : ['success' => false, 'error' => __('Empty response from Groq.')];
            }

            // Default: Google Gemini API (supports both Interactions API and classic generateContent)
            if ($this->usesInteractionsApi($cleanModel)) {
                $response = Http::timeout(12)
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->acceptJson()
                    ->post('https://generativelanguage.googleapis.com/v1beta/interactions', [
                        'model' => $cleanModel,
                        'system_instruction' => $systemInstruction,
                        'input' => $userPrompt,
                    ]);

                if (! $response->successful()) {
                    Log::warning('LiveChat AI (Gemini Interactions) failed', ['status' => $response->status()]);

                    return [
                        'success' => false,
                        'error' => $response->json('error.message') ?: "HTTP {$response->status()}",
                    ];
                }

                $text = $this->extractInteractionText($response->json() ?: []);

                return $text !== ''
                    ? ['success' => true, 'reply' => Str::limit($text, 1500, '')]
                    : ['success' => false, 'error' => __('Empty response from Gemini Interactions API.')];
            }

            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . urlencode($cleanModel) . ':generateContent';

            $response = Http::timeout(12)
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->acceptJson()
                ->post($url, [
                    'system_instruction' => [
                        'parts' => [['text' => $systemInstruction]],
                    ],
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [['text' => $userPrompt]],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'maxOutputTokens' => 300,
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('LiveChat AI (Gemini) failed', ['status' => $response->status()]);

                return [
                    'success' => false,
                    'error' => $response->json('error.message') ?: "HTTP {$response->status()}",
                ];
            }

            $text = trim((string) $response->json('candidates.0.content.parts.0.text', ''));

            return $text !== ''
                ? ['success' => true, 'reply' => Str::limit($text, 1500, '')]
                : ['success' => false, 'error' => __('Empty response from Gemini.')];
        } catch (\Throwable $e) {
            Log::warning('LiveChat AI exception', ['provider' => $provider, 'message' => $e->getMessage()]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    protected function buildSystemInstruction(Tenant $tenant, string $customPrompt, ?TenantCustomer $customer): string
    {
        $company = $tenant->company_name ?: ($tenant->name ?: 'ISP Support');
        $helpline = $tenant->phone ?: ($tenant->support_phone ?? '');

        $lines = [
            "You are a polite, concise customer support assistant for {$company}, an internet service provider (ISP).",
            'Reply in the same language as the customer (Bengali if they write in Bengali, English if they write in English).',
            'Keep answers short (2-4 sentences max), helpful, and accurate.',
            'Never invent prices, discounts, passwords, or technical promises you do not know.',
            'If the issue needs a technician or account change, tell them a support representative will follow up shortly.',
        ];

        if ($helpline !== '') {
            $lines[] = "Helpline: {$helpline}";
        }

        // Strictly privacy-safe customer context (NO phone, NO address, NO password, NO NID)
        if ($customer) {
            $ctx = [];
            if ($customer->package?->name) {
                $ctx[] = 'Package: ' . $customer->package->name;
            }
            if ($customer->status) {
                $ctx[] = 'Connection status: ' . $customer->status;
            }
            if ($customer->expiry_date) {
                $ctx[] = 'Expiry date: ' . $customer->expiry_date->format('d-m-Y');
            }
            if (isset($customer->due_amount) && (float) $customer->due_amount > 0) {
                $ctx[] = 'Due amount: ' . number_format((float) $customer->due_amount, 0);
            }
            if (! empty($ctx)) {
                $lines[] = 'Customer account summary (safe non-PII): ' . implode(', ', $ctx);
            }
        }

        if (trim($customPrompt) !== '') {
            $lines[] = "Business instructions:\n" . trim($customPrompt);
        }

        return implode("\n", $lines);
    }

    protected function usesInteractionsApi(string $model): bool
    {
        return true;
    }

    protected function extractInteractionText(array $payload): string
    {
        // Primary: Interactions API v1beta returns `steps` with `type: model_output`
        $steps = $payload['steps'] ?? [];
        if (is_array($steps)) {
            foreach ($steps as $step) {
                if (! is_array($step)) {
                    continue;
                }
                if (($step['type'] ?? '') === 'model_output') {
                    $content = $step['content'] ?? [];
                    if (is_array($content)) {
                        foreach ($content as $part) {
                            if (is_array($part) && ($part['type'] ?? 'text') === 'text' && isset($part['text']) && is_string($part['text']) && trim($part['text']) !== '') {
                                return trim($part['text']);
                            }
                        }
                    }
                }
            }
        }

        // Secondary fallback: `outputs` shape
        $outputs = $payload['outputs'] ?? [];
        if (is_array($outputs)) {
            foreach ($outputs as $output) {
                if (! is_array($output)) {
                    continue;
                }
                if (isset($output['text']) && is_string($output['text']) && trim($output['text']) !== '') {
                    return trim($output['text']);
                }
                $content = $output['content'] ?? [];
                if (is_array($content)) {
                    foreach ($content as $part) {
                        if (is_array($part) && isset($part['text']) && is_string($part['text']) && trim($part['text']) !== '') {
                            return trim($part['text']);
                        }
                    }
                }
            }
        }

        if (isset($payload['output_text']) && is_string($payload['output_text'])) {
            return trim($payload['output_text']);
        }

        return '';
    }

    protected function defaultModelFor(string $provider): string
    {
        return $provider === 'groq' ? 'llama-3.1-8b-instant' : 'gemini-3.5-flash-lite';
    }

    protected function replacePlaceholders(string $template, Tenant $tenant, ?TenantCustomer $customer): string
    {
        $company = $tenant->company_name ?: ($tenant->name ?: 'Support Team');
        $helpline = $tenant->phone ?: ($tenant->support_phone ?? '');
        $customerName = $customer?->name ?: __('Customer');

        return strtr($template, [
            '{company_name}' => $company,
            '{customer_name}' => $customerName,
            '{helpline}' => $helpline,
        ]);
    }

    protected function storeBotMessage(SupportTicket $ticket, string $message): TicketMessage
    {
        return TicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'sender_type' => 'bot',
            'sender_id' => null,
            'message' => trim($message),
            'is_internal_note' => false,
        ]);
    }
}
