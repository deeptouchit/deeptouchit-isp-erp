@extends('tenant.layouts.app')

@section('title', (!empty($showResellerBusinessProfile) ? __('Partner Profile') : (__('My Profile') . ' - ' . $user->name)))

@push('styles')
@if(!empty($showResellerBusinessProfile))
{{-- Page-specific CSS --}}
@endif
@if(empty($showResellerBusinessProfile))
{{-- Page-specific CSS --}}
@endif
@endpush

@section('content')
@if(!empty($showResellerBusinessProfile))
<div class="space-y-3" x-data="profileManager()">

    {{-- 1. TOP HEADER BAR (AGENTS.md Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-building"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Partner Profile') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2">
            @if($isResellerAdmin)
                <a href="{{ route('tenant.settings.profile.print') }}" target="_blank" rel="noopener" class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-certificate text-purple-600 text-[11px] sm:text-xs"></i>
                    <span class="truncate">{{ __('Authorization Certificate') }}</span>
                </a>
                <a href="{{ route('tenant.profile.export') }}" class="h-[32px] sm:h-[34px] px-2.5 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fas fa-file-csv text-slate-500 text-[11px] sm:text-xs"></i>
                    <span class="truncate">{{ __('Export CSV') }}</span>
                </a>
            @endif
        </div>
    </div>

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-xs flex items-center gap-2 shadow-2xs">
            <i class="fas fa-circle-check text-emerald-600 text-sm flex-shrink-0"></i>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 text-xs flex items-center gap-2 shadow-2xs">
            <i class="fas fa-circle-exclamation text-rose-600 text-sm flex-shrink-0"></i>
            <span class="font-medium">{{ session('error') }}</span>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 text-xs space-y-1 shadow-2xs">
            <div class="font-bold flex items-center gap-1.5">
                <i class="fas fa-triangle-exclamation text-rose-600 text-xs"></i>
                <span>{{ __('Warning') }}:</span>
            </div>
            <ul class="list-disc list-inside text-[11px] text-rose-700 pl-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 2. KPI SUMMARY STRIP (Strictly 6 Cards - AGENTS.md Rule 2.B) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        @if($isResellerAdmin)
            {{-- Card 1: Commission Rate --}}
            <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
                <div class="min-w-0 pr-1">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Commission Rate') }}</span>
                    <span class="text-[13px] font-bold text-purple-700 leading-tight block">
                        {{ $stats['commission_rate'] }}%
                    </span>
                </div>
                <div class="w-6 h-6 rounded-md text-[10px] border border-purple-200 bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-percent"></i>
                </div>
            </div>

            {{-- Card 2: Billing Model --}}
            <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
                <div class="min-w-0 pr-1">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Billing Type') }}</span>
                    <span class="text-[13px] font-bold text-slate-800 leading-tight block truncate">
                        {{ $stats['billing_type'] }}
                    </span>
                </div>
                <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-receipt"></i>
                </div>
            </div>

            {{-- Card 3: Active Subscribers --}}
            <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
                <div class="min-w-0 pr-1">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Total Customers') }}</span>
                    <span class="text-[13px] font-bold text-emerald-600 leading-tight block">
                        {{ number_format($stats['active_subscribers']) }}
                    </span>
                </div>
                <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-users"></i>
                </div>
            </div>

            {{-- Card 4: Wallet Balance --}}
            <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
                <div class="min-w-0 pr-1">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Wallet Balance') }}</span>
                    <span class="text-[13px] font-bold text-emerald-600 leading-tight block">
                        @currency($stats['wallet_balance'] ?? ($stats['available_balance'] ?? 0))
                    </span>
                </div>
                <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-wallet"></i>
                </div>
            </div>

            {{-- Card 5: Partner Code / Prefix --}}
            <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
                <div class="min-w-0 pr-1">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Partner Code') }}</span>
                    <span class="text-[13px] font-bold text-indigo-700 leading-tight block truncate">
                        {{ $stats['partner_code'] }}
                    </span>
                </div>
                <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-hashtag"></i>
                </div>
            </div>

            {{-- Card 6: Account Status --}}
            <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
                <div class="min-w-0 pr-1">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Status') }}</span>
                    <span class="text-[13px] font-bold text-teal-600 leading-tight block">
                        {{ $stats['status'] }}
                    </span>
                </div>
                <div class="w-6 h-6 rounded-md text-[10px] border border-teal-200 bg-teal-50 text-teal-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-check-double"></i>
                </div>
            </div>
        @else
            {{-- Non-Admin / Staff / Collector 6 Cards --}}
            {{-- Card 1: Staff ID --}}
            <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
                <div class="min-w-0 pr-1">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Staff ID') }}</span>
                    <span class="text-[13px] font-bold text-purple-700 leading-tight block truncate">
                        {{ $stats['staff_id'] }}
                    </span>
                </div>
                <div class="w-6 h-6 rounded-md text-[10px] border border-purple-200 bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-id-badge"></i>
                </div>
            </div>

            {{-- Card 2: Role --}}
            <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
                <div class="min-w-0 pr-1">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Designation') }}</span>
                    <span class="text-[13px] font-bold text-slate-800 leading-tight block truncate">
                        {{ $stats['role_title'] }}
                    </span>
                </div>
                <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-user-shield"></i>
                </div>
            </div>

            {{-- Card 3: Mobile --}}
            <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
                <div class="min-w-0 pr-1">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Mobile') }}</span>
                    <span class="text-[13px] font-bold text-emerald-600 leading-tight block truncate">
                        {{ $stats['mobile'] }}
                    </span>
                </div>
                <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-phone"></i>
                </div>
            </div>

            {{-- Card 4: Email --}}
            <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
                <div class="min-w-0 pr-1">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Email') }}</span>
                    <span class="text-[13px] font-bold text-slate-700 leading-tight block truncate">
                        {{ $stats['email'] }}
                    </span>
                </div>
                <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-envelope"></i>
                </div>
            </div>

            {{-- Card 5: Joined Date --}}
            <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
                <div class="min-w-0 pr-1">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Joined') }}</span>
                    <span class="text-[13px] font-bold text-indigo-700 leading-tight block truncate">
                        {{ $stats['joined_date'] }}
                    </span>
                </div>
                <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-calendar-alt"></i>
                </div>
            </div>

            {{-- Card 6: Status --}}
            <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
                <div class="min-w-0 pr-1">
                    <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Status') }}</span>
                    <span class="text-[13px] font-bold text-teal-600 leading-tight block">
                        {{ $stats['status'] }}
                    </span>
                </div>
                <div class="w-6 h-6 rounded-md text-[10px] border border-teal-200 bg-teal-50 text-teal-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-check-double"></i>
                </div>
            </div>
        @endif
    </div>

    {{-- 3. TAB NAVIGATION STRIP --}}
    <div class="{{ $isResellerAdmin ? 'grid grid-cols-3' : 'grid grid-cols-2' }} sm:flex sm:items-center gap-1.5 bg-white p-[5px] sm:p-2 rounded-md border border-slate-200 shadow-2xs">
        @if($isResellerAdmin)
            <button type="button"
                    @click="activeTab = 'business'" :aria-pressed="activeTab === 'business'"
                    :class="activeTab === 'business' ? 'bg-cyan-600 text-white font-bold shadow-2xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-600 font-medium'"
                    class="h-[32px] px-2 sm:px-3.5 rounded-lg text-[11px] sm:text-xs transition cursor-pointer flex items-center justify-center gap-1.5 whitespace-nowrap min-w-0">
                <i class="fas fa-building text-[11px] flex-shrink-0"></i>
                <span class="truncate">{{ __('Business Details') }}</span>
            </button>

            <button type="button"
                    @click="activeTab = 'financial'" :aria-pressed="activeTab === 'financial'"
                    :class="activeTab === 'financial' ? 'bg-cyan-600 text-white font-bold shadow-2xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-600 font-medium'"
                    class="h-[32px] px-2 sm:px-3.5 rounded-lg text-[11px] sm:text-xs transition cursor-pointer flex items-center justify-center gap-1.5 whitespace-nowrap min-w-0">
                <i class="fas fa-file-invoice text-[11px] flex-shrink-0"></i>
                <span class="truncate">{{ __('Billing & Rates') }}</span>
            </button>

            <button type="button"
                    @click="activeTab = 'upstream'" :aria-pressed="activeTab === 'upstream'"
                    :class="activeTab === 'upstream' ? 'bg-cyan-600 text-white font-bold shadow-2xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-600 font-medium'"
                    class="h-[32px] px-2 sm:px-3.5 rounded-lg text-[11px] sm:text-xs transition cursor-pointer flex items-center justify-center gap-1.5 whitespace-nowrap min-w-0">
                <i class="fas fa-network-wired text-[11px] flex-shrink-0"></i>
                <span class="truncate">{{ __('ISP Info') }}</span>
            </button>
        @else
            <button type="button"
                    @click="activeTab = 'personal'" :aria-pressed="activeTab === 'personal'"
                    :class="activeTab === 'personal' ? 'bg-cyan-600 text-white font-bold shadow-2xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-600 font-medium'"
                    class="px-3.5 py-1.5 rounded-lg text-xs transition cursor-pointer flex items-center gap-1.5">
                <i class="fas fa-user-circle text-[11px]"></i>
                <span>{{ __('Personal Profile') }}</span>
            </button>

            <button type="button"
                    @click="activeTab = 'security'" :aria-pressed="activeTab === 'security'"
                    :class="activeTab === 'security' ? 'bg-cyan-600 text-white font-bold shadow-2xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-600 font-medium'"
                    class="px-3.5 py-1.5 rounded-lg text-xs transition cursor-pointer flex items-center gap-1.5">
                <i class="fas fa-lock text-[11px]"></i>
                <span>{{ __('Security') }}</span>
            </button>
        @endif
    </div>

    {{-- TAB 1: BUSINESS / PERSONAL PROFILE & CONTACT INFO --}}
    <div x-show="activeTab === 'business' || activeTab === 'personal'" class="w-full space-y-4">
        <form id="profileForm" action="{{ route('tenant.settings.profile.update') }}" method="POST" class="space-y-4">
            @csrf

            @if($isResellerAdmin)
                <!-- Business Details Card (Admin Only) -->
                <div class="bg-white p-3.5 sm:p-5 rounded-lg border border-slate-200 shadow-xs space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h3 class="text-xs font-bold text-slate-800">{{ __('Business Information') }}</h3>
                        <span class="px-2.5 py-0.5 rounded text-[10.5px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                            {{ $reseller->code ?? __('N/A') }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5">
                        <!-- Partner Name (Read-Only) -->
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Partner Name') }}
                            </label>
                            <input type="text"
                                   value="{{ $reseller->name ?? '' }}"
                                   readonly
                                   class="w-full bg-slate-100 border border-slate-200 text-slate-600 rounded-lg text-xs px-3 py-1.5 cursor-not-allowed font-medium shadow-2xs">
                        </div>

                        <!-- Partner Prefix (Read-Only) -->
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Username Prefix') }}
                            </label>
                            <input type="text"
                                   value="{{ $reseller->prefix ?? ($reseller->code ?? 'RES') }}"
                                   readonly
                                   class="w-full bg-slate-100 border border-slate-200 text-slate-600 rounded-lg text-xs px-3 py-1.5 cursor-not-allowed font-bold shadow-2xs">
                        </div>

                        <!-- Contact Person -->
                        <div>
                            <label for="contact_person" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Contact Person') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   id="contact_person"
                                   name="contact_person" maxlength="150"
                                   value="{{ old('contact_person', $reseller->contact_person) }}"
                                   required
                                   placeholder="{{ __('Contact Person Name') }}"
                                   class="w-full border @error('contact_person', 'profile') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border-slate-200 text-slate-800 @enderror rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        @error('contact_person', 'profile') <p class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <!-- Mobile -->
                        <div>
                            <label for="mobile" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Mobile Number') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   id="mobile"
                                   name="mobile" maxlength="30" inputmode="tel"
                                   value="{{ old('mobile', $reseller->mobile) }}"
                                   required
                                   placeholder="017xxxxxxxx"
                                   class="w-full border @error('mobile', 'profile') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border-slate-200 text-slate-800 @enderror rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        @error('mobile', 'profile') <p class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <!-- Email -->
                        <div>
                            <label for="email" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Email Address') }}
                            </label>
                            <input type="email"
                                   id="email"
                                   name="email" maxlength="100"
                                   value="{{ old('email', $reseller->email) }}"
                                   placeholder="partner@isp.com"
                                   class="w-full border @error('email', 'profile') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border-slate-200 text-slate-800 @enderror rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                        @error('email', 'profile') <p class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <!-- 24/7 Support Helpline (Optional) -->
                        <div>
                            <label for="support_hotline" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('24/7 Support Helpline') }}
                            </label>
                            <input type="text"
                                   id="support_hotline"
                                   name="support_hotline" maxlength="100" inputmode="tel"
                                   value="{{ old('support_hotline', $reseller->support_hotline) }}"
                                   placeholder="{{ __('e.g. 017xxxxxxxx') }}"
                                   class="w-full border @error('support_hotline', 'profile') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border-slate-200 text-slate-800 @enderror rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">
                            <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Shown to your customers on Call Support (falls back to Mobile Number if empty).') }}</span>
                            @error('support_hotline', 'profile') <p class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <!-- Location / Address -->
                        <div class="sm:col-span-2 md:col-span-3">
                            <label for="address" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Office Address') }}
                            </label>
                            <textarea id="address"
                                      name="address" maxlength="500"
                                      rows="2"
                                      placeholder="{{ __('Full office address...') }}"
                                      class="w-full border @error('address', 'profile') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border-slate-200 text-slate-800 @enderror rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">{{ old('address', $reseller->address) }}</textarea>
                        @error('address', 'profile') <p class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <!-- Notes -->
                        <div class="sm:col-span-2 md:col-span-3">
                            <label for="notes" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                {{ __('Notes') }}
                            </label>
                            <textarea id="notes"
                                      name="notes" maxlength="1000"
                                      rows="2"
                                      placeholder="{{ __('Coverage areas or special notes...') }}"
                                      class="w-full border @error('notes', 'profile') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 text-rose-900 @else bg-slate-50 border-slate-200 text-slate-800 @enderror rounded-lg text-xs px-3 py-1.5 focus:bg-white focus:border-cyan-500 shadow-2xs">{{ old('notes', $reseller->notes) }}</textarea>
                        @error('notes', 'profile') <p class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <!-- Submit Button Inside Business Card -->
                    <div class="pt-2 flex justify-center">
                        <button type="submit" class="px-5 py-2 bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs rounded-lg shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                            <i class="fas fa-check text-xs"></i>
                            <span>{{ __('Save Profile') }}</span>
                        </button>
                    </div>
                </div>
            @endif
        </form>
    </div>

    @if($isResellerAdmin)
        {{-- TAB 2: FINANCIAL & TARIFF TERMS (Admin Only) --}}
        <div x-show="activeTab === 'financial'" class="space-y-4" style="display: none;">
            <div class="bg-white p-3.5 sm:p-5 rounded-lg border border-slate-200 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-xs font-bold text-slate-800">{{ __('Billing & Rate Details') }}</h3>
                    <span class="px-2.5 py-0.5 rounded text-[10.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        {{ $stats['status'] }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5">
                    <!-- Commission Rate -->
                    <div class="p-3 bg-purple-50/50 rounded-lg border border-purple-100 space-y-1">
                        <span class="text-[10px] uppercase font-bold text-purple-700 block tracking-wider">{{ __('Commission Rate') }}</span>
                        <span class="text-lg font-bold text-purple-900 block leading-tight">
                            {{ $stats['commission_rate'] }}%
                        </span>
                    </div>

                    <!-- Billing Type -->
                    <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 space-y-1">
                        <span class="text-[10px] uppercase font-bold text-slate-600 block tracking-wider">{{ __('Billing Type') }}</span>
                        <span class="text-base font-bold text-slate-800 block leading-tight">
                            {{ $stats['billing_type'] }}
                        </span>
                    </div>

                    <!-- Credit Limit -->
                    <div class="p-3 bg-blue-50/50 rounded-lg border border-blue-100 space-y-1">
                        <span class="text-[10px] uppercase font-bold text-blue-700 block tracking-wider">{{ __('Credit Limit') }}</span>
                        <span class="text-lg font-bold text-blue-900 block leading-tight">
                            @currency($reseller->credit_limit ?? 0)
                        </span>
                    </div>

                    <!-- Monthly Panel Subscription Charge -->
                    <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 space-y-1">
                        <span class="text-[10px] uppercase font-bold text-slate-600 block tracking-wider">{{ __('Monthly Fee') }}</span>
                        <span class="text-base font-bold text-slate-800 block leading-tight">
                            @currency($reseller->monthly_panel_charge ?? 0)
                        </span>
                    </div>

                    <!-- Panel Expiry Date -->
                    <div class="p-3 bg-slate-50 rounded-lg border border-slate-200 space-y-1">
                        <span class="text-[10px] uppercase font-bold text-slate-600 block tracking-wider">{{ __('Expiry Date') }}</span>
                        <span class="text-base font-bold text-slate-800 block leading-tight">
                            {{ $reseller->panel_expiry_date ? $reseller->panel_expiry_date->format('d M, Y') : __('N/A') }}
                        </span>
                    </div>

                    <!-- Available Balance -->
                    <div class="p-3 bg-emerald-50/50 rounded-lg border border-emerald-100 space-y-1">
                        <span class="text-[10px] uppercase font-bold text-emerald-700 block tracking-wider">{{ __('Total Available Balance') }}</span>
                        <span class="text-lg font-bold text-emerald-900 block leading-tight">
                            @currency($stats['available_balance'])
                        </span>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($isResellerAdmin)
        {{-- TAB 4: HOST ISP NETWORK & UPSTREAM INFO (Admin Only) --}}
        <div x-show="activeTab === 'upstream'" class="space-y-4" style="display: none;">
            <div class="bg-white p-3.5 sm:p-5 rounded-lg border border-slate-200 shadow-xs space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <h3 class="text-xs font-bold text-slate-800">{{ __('ISP Information') }}</h3>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5">
                    <div>
                        <span class="text-[10px] text-slate-400 font-medium block uppercase tracking-wider">{{ __('ISP Company') }}</span>
                        <span class="text-xs font-bold text-slate-800 block mt-0.5">{{ $tenant->company_name ?? ($tenant->name ?? 'ISP Provider') }}</span>
                    </div>

                    <div>
                        <span class="text-[10px] text-slate-400 font-medium block uppercase tracking-wider">{{ __('Support Phone') }}</span>
                        <span class="text-xs font-bold text-purple-700 block mt-0.5">{{ $tenant->support_hotline ?: ($tenant->phone ?? __('N/A')) }}</span>
                    </div>

                    <div>
                        <span class="text-[10px] text-slate-400 font-medium block uppercase tracking-wider">{{ __('Billing Phone') }}</span>
                        <span class="text-xs font-bold text-slate-800 block mt-0.5">{{ $tenant->billing_phone ?: ($tenant->phone ?? __('N/A')) }}</span>
                    </div>

                    <div>
                        <span class="text-[10px] text-slate-400 font-medium block uppercase tracking-wider">{{ __('Support Email') }}</span>
                        <span class="text-xs text-slate-800 block mt-0.5">{{ $tenant->email ?? __('N/A') }}</span>
                    </div>

                    <div>
                        <span class="text-[10px] text-slate-400 font-medium block uppercase tracking-wider">{{ __('BTRC License') }}</span>
                        <span class="text-xs font-bold text-slate-800 block mt-0.5">{{ $tenant->btrc_license_no ?: __('N/A') }}</span>
                    </div>

                    <div>
                        <span class="text-[10px] text-slate-400 font-medium block uppercase tracking-wider">{{ __('Office Address') }}</span>
                        <span class="text-xs text-slate-700 block mt-0.5">{{ $tenant->address ?? __('N/A') }}</span>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
@else
<div class="space-y-3" x-data="profileManager()">
    
    {{-- 1. TOP HEADER BAR (AGENTS.md Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:px-3.5 sm:py-2.5 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-id-card"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('My Profile') }}</h1>
        </div>
        <div class="grid grid-cols-1 sm:flex sm:items-center gap-1.5">
            <button type="button" @click="submitProfileForm()" class="h-[32px] sm:h-[34px] px-3.5 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-save text-[11px] sm:text-xs"></i>
                <span>{{ __('Save Changes') }}</span>
            </button>
        </div>
    </div>

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-lg text-emerald-800 text-xs flex items-center gap-2 shadow-2xs">
            <i class="fas fa-circle-check text-emerald-600 text-sm flex-shrink-0"></i>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-3 bg-rose-50 border border-rose-200 rounded-lg text-rose-800 text-xs flex items-center gap-2 shadow-2xs">
            <i class="fas fa-circle-exclamation text-rose-600 text-sm flex-shrink-0"></i>
            <span class="font-medium">{{ session('error') }}</span>
        </div>
    @endif

    @php
        $allProfileErrors = array_merge($errors->all(), $errors->profile->all(), $errors->password->all());
    @endphp
    @if(!empty($allProfileErrors))
        <div class="p-3 bg-rose-50 border border-rose-200 rounded-lg text-rose-800 text-xs space-y-1 shadow-2xs">
            <div class="font-bold flex items-center gap-1.5">
                <i class="fas fa-triangle-exclamation text-rose-600 text-xs"></i>
                <span>{{ __('Warning') }}:</span>
            </div>
            <ul class="list-disc list-inside text-[11px] text-rose-700 pl-2">
                @foreach($allProfileErrors as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 2. KPI SUMMARY STRIP (Strictly 6 Cards - AGENTS.md Rule 2.B) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        {{-- Card 1: Staff ID --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Staff ID') }}</span>
                <span class="text-[13px] font-bold font-mono text-purple-700 leading-tight block truncate">
                    {{ $stats['staff_id'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-purple-200 bg-purple-50 text-purple-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-id-badge"></i>
            </div>
        </div>

        {{-- Card 2: Role / Designation --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Designation') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-800 leading-tight block truncate">
                    {{ $stats['role_title'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-user-shield"></i>
            </div>
        </div>

        {{-- Card 3: Mobile --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Mobile') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-600 leading-tight block truncate">
                    {{ $stats['mobile'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-phone"></i>
            </div>
        </div>

        {{-- Card 4: Email --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Email') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-700 leading-tight block truncate">
                    {{ $stats['email'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-envelope"></i>
            </div>
        </div>

        {{-- Card 5: Joined Date --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Joined') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-700 leading-tight block truncate">
                    {{ $stats['joined_date'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-calendar-alt"></i>
            </div>
        </div>

        {{-- Card 6: Status --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Status') }}</span>
                <span class="text-[13px] font-bold font-mono text-teal-600 leading-tight block">
                    {{ $stats['status'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-teal-200 bg-teal-50 text-teal-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-check-double"></i>
            </div>
        </div>
    </div>

    {{-- 3. TAB NAVIGATION STRIP --}}
    <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 bg-white p-[5px] sm:p-2 rounded-md border border-slate-200 shadow-2xs">
        <button type="button" 
                @click="activeTab = 'personal'" 
                :class="activeTab === 'personal' ? 'bg-purple-600 text-white font-bold shadow-2xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-600 font-medium'"
                class="h-[32px] px-2.5 sm:px-3.5 rounded-lg text-xs transition cursor-pointer flex items-center justify-center gap-1.5 whitespace-nowrap min-w-0">
            <i class="fas fa-user-circle text-[11px] flex-shrink-0"></i>
            <span class="truncate">{{ __('1. Personal Profile') }}</span>
        </button>

        <button type="button" 
                @click="activeTab = 'security'" 
                :class="activeTab === 'security' ? 'bg-purple-600 text-white font-bold shadow-2xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-600 font-medium'"
                class="h-[32px] px-2.5 sm:px-3.5 rounded-lg text-xs transition cursor-pointer flex items-center justify-center gap-1.5 whitespace-nowrap min-w-0">
            <i class="fas fa-lock text-[11px] flex-shrink-0"></i>
            <span class="truncate">{{ __('2. Security') }}</span>
        </button>
    </div>

    {{-- TAB 1: PERSONAL PROFILE & CONTACT INFO --}}
    <div x-show="activeTab === 'personal'" class="space-y-4">
        <form id="profileForm" action="{{ route('tenant.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            <!-- User Profile & Avatar Card -->
            <div class="bg-white p-3.5 sm:p-5 rounded-lg border border-slate-200 shadow-xs space-y-4">
                <div class="border-b border-slate-100 pb-3 flex items-center justify-between gap-2">
                    <h3 class="text-xs font-bold text-slate-800">{{ __('Personal Profile & Avatar') }}</h3>
                    <span class="text-[10.5px] text-slate-400 font-medium hidden sm:inline">{{ __('Avatar & Login Information') }}</span>
                </div>

                <!-- Avatar Upload Section -->
                <div class="flex flex-col sm:flex-row items-center gap-4 p-3.5 bg-slate-50/80 rounded-lg border border-slate-200/80">
                    <div class="relative group flex-shrink-0">
                        <!-- Image Preview or Initials -->
                        <template x-if="avatarPreview">
                            <img :src="avatarPreview" alt="Avatar Preview" class="w-16 h-16 rounded-full object-cover ring-2 ring-purple-400 shadow-xs">
                        </template>
                        <template x-if="!avatarPreview">
                            @if(!empty($user->avatar_url))
                                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-16 h-16 rounded-full object-cover ring-2 ring-purple-300 shadow-xs">
                            @else
                                <div class="w-16 h-16 rounded-full bg-gradient-to-tr from-purple-600 to-indigo-600 text-white flex items-center justify-center font-bold text-lg shadow-xs">
                                    {{ mb_strtoupper(mb_substr(trim($user->name ?? ''), 0, 1, 'UTF-8'), 'UTF-8') ?: 'U' }}
                                </div>
                            @endif
                        </template>

                        <!-- Hover Overlay Change Button -->
                        <label for="avatarInput" class="absolute inset-0 rounded-full bg-black/40 flex items-center justify-center text-white text-xs opacity-0 group-hover:opacity-100 transition cursor-pointer">
                            <i class="fas fa-camera"></i>
                        </label>
                    </div>

                    <div class="flex-1 text-center sm:text-left space-y-1">
                        <div class="flex items-center justify-center sm:justify-start gap-2">
                            <label for="avatarInput" class="px-3 py-1 bg-white hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-semibold border border-slate-200 shadow-2xs transition cursor-pointer inline-flex items-center gap-1.5">
                                <i class="fas fa-upload text-[10px]"></i>
                                <span>{{ __('Upload Photo') }}</span>
                            </label>
                            <input type="file" id="avatarInput" name="avatar" accept="image/*" class="hidden" @change="handleAvatarSelect($event)">

                            <template x-if="avatarPreview || '{{ $user->avatar ? 'true' : '' }}'">
                                <button type="button" @click="removeAvatar()" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg text-xs font-semibold border border-rose-200 transition cursor-pointer inline-flex items-center gap-1">
                                    <i class="fas fa-trash-alt text-[10px]"></i>
                                    <span>{{ __('Remove') }}</span>
                                </button>
                            </template>
                        </div>
                        <input type="hidden" name="remove_avatar" :value="removeAvatarFlag ? '1' : '0'">
                        <p class="text-[10.5px] text-slate-500">{{ __('Supports JPG, PNG or WEBP (Max 2MB). Recommended square aspect ratio.') }}</p>
                    </div>
                </div>

                <!-- Personal Information Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Full Name') }} <span class="text-rose-500">*</span></label>
                        <input type="text" name="user_name" value="{{ old('user_name', $user->name) }}" required
                               class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-purple-500 font-medium">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Email Address (Login)') }} <span class="text-rose-500">*</span></label>
                        <input type="email" name="user_email" value="{{ old('user_email', $user->email) }}" required
                               class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-purple-500 font-medium font-mono">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Mobile Number') }}</label>
                        <input type="text" name="user_mobile" value="{{ old('user_mobile', $user->mobile ?: $user->phone) }}"
                               class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-purple-500 font-medium font-mono" placeholder="017xxxxxxxx">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Residential Address') }}</label>
                        <input type="text" name="address" value="{{ old('address', $user->address) }}"
                               class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-purple-500 font-medium" placeholder="House / Street, Area, City">
                    </div>
                </div>
            </div>

            <!-- Save Action Button -->
            <div class="flex items-center justify-end">
                <button type="submit" class="w-full sm:w-auto h-[34px] px-5 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fas fa-save"></i>
                    <span>{{ __('Save Profile Details') }}</span>
                </button>
            </div>
        </form>
    </div>

    {{-- TAB 2: SECURITY & PASSWORD UPDATE --}}
    <div x-show="activeTab === 'security'" class="space-y-4" style="display: none;">
        <form action="{{ route('tenant.profile.password') }}" method="POST" class="space-y-4">
            @csrf

            <div class="bg-white p-3.5 sm:p-5 rounded-lg border border-slate-200 shadow-xs space-y-4">
                <div class="border-b border-slate-100 pb-3 flex items-center justify-between gap-2">
                    <h3 class="text-xs font-bold text-slate-800">{{ __('Change Account Password') }}</h3>
                    <span class="text-[10.5px] text-slate-400 font-medium hidden sm:inline">{{ __('Update your login credentials securely') }}</span>
                </div>

                <div class="max-w-md space-y-3.5">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Current Password') }} <span class="text-rose-500">*</span></label>
                        <input type="password" name="current_password" required
                               class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-purple-500 font-medium"
                               placeholder="••••••••">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('New Password') }} <span class="text-rose-500">*</span></label>
                        <input type="password" name="password" required minlength="6"
                               class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-purple-500 font-medium"
                               placeholder="{{ __('Minimum 6 characters') }}">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('Confirm New Password') }} <span class="text-rose-500">*</span></label>
                        <input type="password" name="password_confirmation" required minlength="6"
                               class="w-full h-[34px] bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-purple-500 font-medium"
                               placeholder="••••••••">
                    </div>
                </div>
            </div>

            <!-- Update Password Action Button -->
            <div class="flex items-center justify-end">
                <button type="submit" class="w-full sm:w-auto h-[34px] px-5 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fas fa-key"></i>
                    <span>{{ __('Update Password') }}</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endif
@endsection

@push('scripts')
@if(!empty($showResellerBusinessProfile))
<script>
function profileManager() {
    return {
        activeTab: @js($errors->password->any() ? 'security' : ($isResellerAdmin ? 'business' : 'personal')),
        avatarPreview: null,
        hasExistingAvatar: @json(!empty($user->avatar)),
        removeAvatarFlag: @js((bool) old('remove_avatar', false)),
        avatarError: '',
        showCurrentPass: false,
        showNewPass: false,
        showConfPass: false,
        handleAvatarChange(event) {
            this.clearPreview();
            this.avatarError = '';
            const file = event.target.files[0];
            if (!file) return;

            if (file.size > 2 * 1024 * 1024) {
                this.avatarError = @js(__('Profile photo must be 2 MB or smaller.'));
                event.target.value = '';
                return;
            }

            this.avatarPreview = URL.createObjectURL(file);
            this.removeAvatarFlag = false;
        },
        removeAvatar() {
            this.clearPreview();
            this.avatarError = '';
            this.removeAvatarFlag = true;
            this.$refs.avatarInput.value = '';
        },
        clearPreview() {
            if (this.avatarPreview) URL.revokeObjectURL(this.avatarPreview);
            this.avatarPreview = null;
        },
        destroy() {
            this.clearPreview();
        }
    };
}
</script>
@else
<script>
function profileManager() {
    return {
        activeTab: @js($errors->password->any() ? 'security' : 'personal'),
        avatarPreview: null,
        removeAvatarFlag: false,

        handleAvatarSelect(event) {
            const file = event.target.files[0];
            if (file) {
                this.avatarPreview = URL.createObjectURL(file);
                this.removeAvatarFlag = false;
            }
        },

        removeAvatar() {
            this.avatarPreview = null;
            this.removeAvatarFlag = true;
            const input = document.getElementById('avatarInput');
            if (input) input.value = '';
        },

        submitProfileForm() {
            const form = document.getElementById('profileForm');
            if (form) {
                form.submit();
            }
        }
    };
}
</script>
@endif
@endpush
