@props([
    'context' => 'login',
])
@php
    $captcha = app(\App\Services\Security\CaptchaService::class);
    $enabled = $captcha->isEnabledFor($context);
    $provider = $enabled ? $captcha->provider() : 'disabled';
    $challenge = $provider === 'internal_math' ? $captcha->mathChallenge($context) : null;
    $siteKey = $captcha->siteKey();
    $widgetId = 'captcha_' . $context . '_' . substr(md5($context . $provider), 0, 6);
@endphp

@if($enabled)
    <div class="space-y-1.5" data-captcha-provider="{{ $provider }}">
        @if($provider === 'internal_math' && $challenge)
            <label for="{{ $widgetId }}" class="block text-[11px] font-semibold text-slate-700">
                {{ __('Security Check') }} <span class="text-rose-500">*</span>
            </label>
            <div class="flex items-center gap-2">
                <span class="h-[38px] px-3 rounded-md bg-slate-100 border border-slate-300 text-slate-800 text-xs font-bold font-mono inline-flex items-center justify-center whitespace-nowrap select-none">
                    {{ $challenge['question'] }}
                </span>
                <input type="text"
                       inputmode="numeric"
                       autocomplete="off"
                       id="{{ $widgetId }}"
                       name="captcha_answer"
                       placeholder="{{ __('Answer') }}"
                       required
                       class="flex-1 min-w-0 h-[38px] px-3 rounded-md border @error('captcha_answer') border-rose-500 bg-rose-50/30 @else border-slate-300 bg-white @enderror text-xs font-mono text-slate-900 focus:outline-none focus:ring-1 focus:ring-cyan-500 focus:border-cyan-500">
            </div>
            @error('captcha_answer')
                <p role="alert" class="text-[11px] text-rose-600 font-semibold">{{ $message }}</p>
            @enderror
        @elseif($provider === 'cloudflare_turnstile')
            <div class="cf-turnstile" data-sitekey="{{ $siteKey }}" data-theme="light"></div>
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            @error('captcha_token')
                <p role="alert" class="text-[11px] text-rose-600 font-semibold">{{ $message }}</p>
            @enderror
        @elseif($provider === 'recaptcha_v3')
            <input type="hidden" name="g-recaptcha-response" id="{{ $widgetId }}" value="">
            <script src="https://www.google.com/recaptcha/api.js?render={{ urlencode($siteKey) }}"></script>
            <script>
                (function () {
                    var input = document.getElementById(@js($widgetId));
                    if (!input || !input.form) return;
                    var executing = false;
                    input.form.addEventListener('submit', function (event) {
                        if (input.value || executing || typeof grecaptcha === 'undefined') return;
                        event.preventDefault();
                        executing = true;
                        grecaptcha.ready(function () {
                            grecaptcha.execute(@js($siteKey), { action: @js($context) }).then(function (token) {
                                input.value = token;
                                input.form.submit();
                            }).catch(function () {
                                executing = false;
                            });
                        });
                    });
                })();
            </script>
            @error('captcha_token')
                <p role="alert" class="text-[11px] text-rose-600 font-semibold">{{ $message }}</p>
            @enderror
        @endif
    </div>
@endif
