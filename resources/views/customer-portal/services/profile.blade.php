@extends('customer-portal.layouts.app')

@section('title', __('My Account'))

@section('hero')
<div class="relative flex items-center justify-between gap-3 pt-0 pb-0 overflow-visible">
    <div class="min-w-0 z-10 pr-2">
        <h2 id="profile-title" class="text-xl sm:text-2xl font-extrabold text-white tracking-tight leading-tight">{{ __('My Account') }}</h2>
        <p class="text-[11.5px] sm:text-xs text-pink-100/95 mt-0.5 leading-snug">{{ __('Manage your profile, settings and more') }}</p>
    </div>

    <div class="relative flex-shrink-0 w-28 sm:w-32 h-20 sm:h-24 flex items-end justify-center pointer-events-none select-none">
        <svg viewBox="0 0 140 100" class="absolute inset-0 w-full h-full opacity-85" aria-hidden="true">
            <path d="M12 95 C30 68, 70 60, 128 78 L140 100 L0 100 Z" fill="url(#accountWaveGrad)" />
            <path d="M108 68 C104 42, 118 22, 128 16 C132 34, 126 56, 114 70 Z" fill="#ec4899" fill-opacity="0.45" />
            <path d="M116 74 C118 52, 130 38, 138 34 C138 50, 130 66, 120 76 Z" fill="#f472b6" fill-opacity="0.4" />
            <defs>
                <linearGradient id="accountWaveGrad" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#f97316" stop-opacity="0.85" />
                    <stop offset="100%" stop-color="#d80e6e" stop-opacity="0.25" />
                </linearGradient>
            </defs>
        </svg>
        <img src="{{ asset('images/portal-account-router.png') }}"
             alt="{{ __('My Account') }}"
             class="relative z-10 h-20 sm:h-24 w-auto object-contain drop-shadow-[0_6px_14px_rgba(0,0,0,0.28)]" />
    </div>
</div>
@endsection

@section('content')
@php
    $daysLeft = $customer->expiry_date ? max(0, (int) \Carbon\Carbon::today()->diffInDays($customer->expiry_date, false)) : null;
    $isActiveStatus = strtolower((string) ($customer->effective_status ?? '')) === 'active';
    $avatarInitial = mb_strtoupper(mb_substr(trim((string) ($customer->name ?: 'C')), 0, 1, 'UTF-8'), 'UTF-8');
    $zoneName = $customer->zone?->name
        ?? (is_string($customer->getRawOriginal('zone')) && $customer->getRawOriginal('zone') !== '' ? $customer->getRawOriginal('zone') : __('N/A'));
    $subAreaName = $customer->thana ?: ($customer->sub_zone ?: __('N/A'));
    $bandwidthDisplay = ($customer->package && ($customer->package->download_speed || $customer->package->upload_speed))
        ? ($customer->package->download_speed . '/' . $customer->package->upload_speed . ' Mbps')
        : ($customer->bandwidth ?: __('N/A'));
    $monthlyFee = $customer->monthly_bill ?? ($customer->package?->price ?? 0);
    $graceDays = (int) ($customer->grace_period_days ?? 0);
    $graceLabel = $graceDays === 1 ? __(':count Day', ['count' => 1]) : __(':count Days', ['count' => $graceDays]);
@endphp

<section class="space-y-3.5" aria-labelledby="profile-title">
    {{-- 1. Floating Profile Summary Card --}}
    <div class="-mt-6 relative z-20 rounded-2xl bg-white border border-pink-100/90 p-3.5 sm:p-4 shadow-md flex items-center justify-between gap-3">
        <div class="flex items-center gap-3.5 min-w-0">
            <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full border-2 border-[#d80e6e] bg-gradient-to-br from-pink-50 to-rose-100 text-[#d80e6e] flex items-center justify-center font-extrabold text-xl flex-shrink-0 shadow-xs overflow-hidden">
                @if($customer->avatar_url)
                    <img src="{{ $customer->avatar_url }}" alt="{{ $customer->name }}" class="w-full h-full object-cover" />
                @else
                    {{ $avatarInitial }}
                @endif
            </div>
            <div class="min-w-0">
                <h3 class="text-base sm:text-lg font-extrabold text-slate-900 truncate leading-tight">{{ $customer->name }}</h3>
                <p class="text-xs text-slate-500 font-mono truncate mt-0.5">{{ __('Customer ID') }}: {{ $customer->customer_id }}</p>
                <span class="mt-1.5 inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10.5px] font-bold {{ $isActiveStatus ? 'bg-[#d80e6e] text-white' : 'bg-rose-100 text-rose-700' }}">
                    <i class="fas fa-circle text-[6px]"></i>
                    <span class="capitalize">{{ $customer->effective_status }}</span>
                </span>
            </div>
        </div>

        <button type="button"
                id="open-profile-edit-modal"
                class="inline-flex items-center gap-1.5 rounded-full bg-pink-50 hover:bg-pink-100 border border-pink-200/80 px-3 py-1.5 text-xs font-bold text-[#d80e6e] transition flex-shrink-0 whitespace-nowrap cursor-pointer">
            <i class="fas fa-pen text-[10px]"></i>
            <span>{{ __('Edit') }}</span>
        </button>
    </div>

    {{-- 2. Account & Connection Details Card --}}
    <div class="rounded-2xl bg-white border border-pink-100/80 shadow-sm overflow-hidden">
        <div class="px-4 py-2.5 bg-pink-50/40 border-b border-pink-100 flex items-center gap-2">
            <span class="w-6 h-6 rounded-lg bg-white text-[#d80e6e] flex items-center justify-center text-[10px] shadow-2xs">
                <i class="fas fa-id-card"></i>
            </span>
            <span class="text-xs font-bold text-slate-800">{{ __('Account Details') }}</span>
        </div>
        <dl class="divide-y divide-slate-100 px-4 text-xs">
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500 flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-user-shield text-slate-400 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Guardian') }}</span>
                </dt>
                <dd class="font-semibold text-slate-800 text-right truncate">{{ $customer->father_name ?: __('N/A') }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500 flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-mobile-alt text-slate-400 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Mobile') }}</span>
                </dt>
                <dd class="font-bold font-mono text-slate-800 text-right truncate">
                    @if($customer->phone)
                        <a href="tel:{{ $customer->phone }}" class="text-[#d80e6e] hover:underline">{{ $customer->phone }}</a>
                    @else
                        {{ __('N/A') }}
                    @endif
                </dd>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500 flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-id-badge text-cyan-500 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Portal Login') }}</span>
                </dt>
                <dd class="font-bold font-mono text-cyan-700 text-right truncate">{{ $customer->email ?: $customer->customer_id }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500 flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-store text-rose-500 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Reseller') }}</span>
                </dt>
                <dd class="font-semibold text-slate-800 text-right truncate">{{ $customer->reseller?->name ?? __('Direct ISP') }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500 flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-map-marked-alt text-blue-500 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Area / Zone') }}</span>
                </dt>
                <dd class="font-semibold text-slate-800 text-right truncate">{{ $zoneName }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500 flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-map-signs text-amber-500 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Sub Area') }}</span>
                </dt>
                <dd class="font-semibold text-slate-800 text-right truncate">{{ $subAreaName }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500 flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-tachometer-alt text-cyan-500 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Bandwidth') }}</span>
                </dt>
                <dd class="font-semibold font-mono text-slate-800 text-right truncate">{{ $bandwidthDisplay }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500 flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-money-bill-wave text-emerald-500 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Monthly Fee') }}</span>
                </dt>
                <dd class="font-bold font-mono text-emerald-700 text-right truncate">@currency($monthlyFee)</dd>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500 flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-credit-card text-blue-500 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Billing Type') }}</span>
                </dt>
                <dd class="font-semibold font-mono text-slate-800 text-right capitalize truncate">{{ __(ucfirst($customer->billing_type ?: 'prepaid')) }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500 flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-calendar-times text-rose-500 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Expire Date') }}</span>
                </dt>
                <dd class="font-bold font-mono text-slate-800 text-right truncate">{{ $customer->expiry_date?->format('d M Y') ?? __('N/A') }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500 flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-hourglass-half text-amber-500 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Grace Period') }}</span>
                </dt>
                <dd class="font-semibold font-mono text-slate-800 text-right truncate">{{ $graceLabel }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 py-2.5">
                <dt class="text-slate-500 flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-shield-halved text-emerald-500 w-3.5 text-center text-[11px]"></i>
                    <span>{{ __('Auto-Cut') }}</span>
                </dt>
                <dd class="text-right">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono uppercase border inline-block {{ $customer->auto_cut_enabled ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                        {{ $customer->auto_cut_enabled ? __('ENABLED') : __('DISABLED') }}
                    </span>
                </dd>
            </div>
        </dl>
    </div>

    {{-- 3. Language & Security Card --}}
    <div class="rounded-2xl bg-white border border-pink-100/80 shadow-sm divide-y divide-slate-100">
        <div class="flex items-center justify-between gap-3 px-4 py-3 relative">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-pink-50 text-[#d80e6e] flex items-center justify-center text-sm flex-shrink-0">
                    <i class="fas fa-language"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-extrabold text-slate-900 leading-tight">{{ __('Language') }}</p>
                    <p class="text-[11px] text-slate-500 mt-0.5 truncate">English / বাংলা</p>
                </div>
            </div>

            <div class="relative flex-shrink-0" id="portal-lang-dropdown">
                <button type="button"
                        id="portal-lang-toggle"
                        aria-expanded="false"
                        aria-controls="portal-lang-menu"
                        class="inline-flex items-center gap-1.5 rounded-full bg-[#fdebf4] hover:bg-[#fbd8ea] text-[#d80e6e] px-3 py-1 text-xs font-bold transition cursor-pointer">
                    <span>{{ app()->getLocale() === 'bn' ? 'বাংলা' : 'English' }}</span>
                    <i class="fas fa-chevron-down text-[10px]"></i>
                </button>
                <div id="portal-lang-menu"
                     class="hidden absolute right-0 mt-1.5 w-28 rounded-xl bg-white border border-pink-100 shadow-lg py-1 z-30 text-xs">
                    <a href="{{ route('locale.switch', ['lang' => 'bn']) }}"
                       class="flex items-center justify-between px-3 py-1.5 hover:bg-pink-50 {{ app()->getLocale() === 'bn' ? 'font-bold text-[#d80e6e]' : 'text-slate-700' }}">
                        <span>বাংলা</span>
                        @if(app()->getLocale() === 'bn')
                            <i class="fas fa-check text-[10px]"></i>
                        @endif
                    </a>
                    <a href="{{ route('locale.switch', ['lang' => 'en']) }}"
                       class="flex items-center justify-between px-3 py-1.5 hover:bg-pink-50 {{ app()->getLocale() !== 'bn' ? 'font-bold text-[#d80e6e]' : 'text-slate-700' }}">
                        <span>English</span>
                        @if(app()->getLocale() !== 'bn')
                            <i class="fas fa-check text-[10px]"></i>
                        @endif
                    </a>
                </div>
            </div>
        </div>

        <a href="{{ route('customer.portal.clean.password.edit', ['tenant' => $tenant->slug]) }}"
           class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-pink-50/40 transition rounded-b-2xl">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm flex-shrink-0">
                    <i class="fas fa-shield-halved"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-extrabold text-slate-900 leading-tight">{{ __('Security') }}</p>
                    <p class="text-[11px] text-slate-500 mt-0.5 truncate">{{ __('Password, 2FA and login activity') }}</p>
                </div>
            </div>
            <i class="fas fa-chevron-right text-[11px] text-slate-400 flex-shrink-0"></i>
        </a>
    </div>

    {{-- 4. Logout Button --}}
    <form method="POST" action="{{ route('customer.portal.clean.logout', ['tenant' => $tenant->slug]) }}">
        @csrf
        <button type="submit"
                class="w-full h-11 rounded-xl bg-[#fdebf4] hover:bg-[#fbd8ea] text-[#d80e6e] text-xs font-extrabold flex items-center justify-center gap-2 transition cursor-pointer">
            <i class="fas fa-arrow-right-from-bracket"></i>
            <span>{{ __('Logout') }}</span>
        </button>
    </form>
</section>

{{-- Edit Profile Modal --}}
@php($hasProfileErrors = $errors->hasAny(['name', 'email', 'phone', 'avatar']))
<div id="profile-edit-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="profile-edit-modal-title"
     class="{{ $hasProfileErrors ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4">
    <div class="w-full max-w-md rounded-xl bg-white border border-pink-100 shadow-xl overflow-hidden">
        <div class="px-4 py-3 bg-pink-50/50 border-b border-pink-100 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-white text-[#d80e6e] flex items-center justify-center text-xs shadow-2xs">
                    <i class="fas fa-user-pen"></i>
                </span>
                <h3 id="profile-edit-modal-title" class="text-sm font-extrabold text-slate-900">{{ __('Edit Profile') }}</h3>
            </div>
            <button type="button"
                    id="close-profile-edit-modal"
                    aria-label="{{ __('Close') }}"
                    class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-white flex items-center justify-center transition cursor-pointer">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        <form method="POST"
              action="{{ route('customer.portal.clean.profile.update', ['tenant' => $tenant->slug]) }}"
              enctype="multipart/form-data"
              class="p-4 space-y-3.5">
            @csrf

            <div class="flex items-center gap-3.5 pb-1">
                <div class="w-16 h-16 rounded-full border-2 border-[#d80e6e] bg-pink-50 text-[#d80e6e] flex items-center justify-center font-extrabold text-xl overflow-hidden flex-shrink-0">
                    <img id="avatar-preview-img"
                         src="{{ $customer->avatar_url ?: '' }}"
                         alt="{{ $customer->name }}"
                         class="w-full h-full object-cover {{ $customer->avatar_url ? '' : 'hidden' }}" />
                    <span id="avatar-preview-initial" class="{{ $customer->avatar_url ? 'hidden' : '' }}">{{ $avatarInitial }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <label for="profile-avatar-input"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-pink-50 hover:bg-pink-100 border border-pink-200 px-3 py-1.5 text-xs font-bold text-[#d80e6e] cursor-pointer transition">
                        <i class="fas fa-camera text-[11px]"></i>
                        <span>{{ __('Change Photo') }}</span>
                    </label>
                    <input id="profile-avatar-input"
                           name="avatar"
                           type="file"
                           accept="image/jpeg,image/png,image/webp"
                           class="sr-only" />
                    <p class="mt-1 text-[10.5px] text-slate-500">{{ __('JPG, PNG or WEBP (max 2MB)') }}</p>
                    @error('avatar')
                        <p role="alert" class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="profile-name-input" class="block text-xs font-bold text-slate-700 mb-1">{{ __('Name') }}</label>
                <input id="profile-name-input"
                       name="name"
                       type="text"
                       required
                       maxlength="120"
                       value="{{ old('name', $customer->name) }}"
                       class="w-full h-10 px-3 rounded-lg border border-slate-200 focus:border-[#d80e6e] focus:ring-2 focus:ring-pink-100 text-xs text-slate-900 outline-none" />
                @error('name')
                    <p role="alert" class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="profile-phone-input" class="block text-xs font-bold text-slate-700 mb-1">{{ __('Mobile') }}</label>
                <input id="profile-phone-input"
                       name="phone"
                       type="text"
                       required
                       maxlength="30"
                       value="{{ old('phone', $customer->phone) }}"
                       class="w-full h-10 px-3 rounded-lg border border-slate-200 focus:border-[#d80e6e] focus:ring-2 focus:ring-pink-100 text-xs font-mono text-slate-900 outline-none" />
                @error('phone')
                    <p role="alert" class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="profile-email-input" class="block text-xs font-bold text-slate-700 mb-1">{{ __('Email') }}</label>
                <input id="profile-email-input"
                       name="email"
                       type="email"
                       maxlength="150"
                       value="{{ old('email', $customer->email) }}"
                       placeholder="name@example.com"
                       class="w-full h-10 px-3 rounded-lg border border-slate-200 focus:border-[#d80e6e] focus:ring-2 focus:ring-pink-100 text-xs text-slate-900 outline-none" />
                @error('email')
                    <p role="alert" class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button"
                        id="cancel-profile-edit-modal"
                        class="h-9 px-3.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="submit"
                        class="h-9 px-4 rounded-lg bg-[#d80e6e] hover:bg-[#b90b5d] text-white text-xs font-bold shadow-xs transition cursor-pointer">
                    {{ __('Save Changes') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var wrapper = document.getElementById('portal-lang-dropdown');
        var toggle = document.getElementById('portal-lang-toggle');
        var menu = document.getElementById('portal-lang-menu');

        if (wrapper && toggle && menu) {
            function closeMenu() {
                menu.classList.add('hidden');
                toggle.setAttribute('aria-expanded', 'false');
            }

            toggle.addEventListener('click', function (event) {
                event.stopPropagation();
                if (menu.classList.contains('hidden')) {
                    menu.classList.remove('hidden');
                    toggle.setAttribute('aria-expanded', 'true');
                } else {
                    closeMenu();
                }
            });

            document.addEventListener('click', function (event) {
                if (!wrapper.contains(event.target)) {
                    closeMenu();
                }
            });
        }

        var modal = document.getElementById('profile-edit-modal');
        var openModalBtn = document.getElementById('open-profile-edit-modal');
        var closeModalBtn = document.getElementById('close-profile-edit-modal');
        var cancelModalBtn = document.getElementById('cancel-profile-edit-modal');
        var avatarInput = document.getElementById('profile-avatar-input');
        var avatarPreviewImg = document.getElementById('avatar-preview-img');
        var avatarPreviewInitial = document.getElementById('avatar-preview-initial');

        function openModal() {
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeModal() {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        if (openModalBtn) openModalBtn.addEventListener('click', openModal);
        if (closeModalBtn) closeModalBtn.addEventListener('click', closeModal);
        if (cancelModalBtn) cancelModalBtn.addEventListener('click', closeModal);

        if (modal) {
            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    closeModal();
                }
            });
        }

        if (avatarInput && avatarPreviewImg && avatarPreviewInitial) {
            avatarInput.addEventListener('change', function (event) {
                var file = event.target.files && event.target.files[0];
                if (!file) return;
                var reader = new FileReader();
                reader.onload = function (e) {
                    avatarPreviewImg.src = e.target.result;
                    avatarPreviewImg.classList.remove('hidden');
                    avatarPreviewInitial.classList.add('hidden');
                };
                reader.readAsDataURL(file);
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                if (menu && toggle) {
                    menu.classList.add('hidden');
                    toggle.setAttribute('aria-expanded', 'false');
                }
                closeModal();
            }
        });
    });
</script>
@endpush
