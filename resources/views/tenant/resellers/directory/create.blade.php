@extends('tenant.layouts.app')

@section('title', __('Onboard New Reseller') . ' - ' . ($tenant->company_name ?? $tenant->name))

@section('content')
<div class="space-y-3">
    {{-- Header --}}
    <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs p-[5px] sm:px-4 sm:py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-8 h-8 rounded-lg bg-cyan-50 border border-cyan-200/80 text-cyan-600 flex items-center justify-center shrink-0">
                <i class="fas fa-user-plus text-xs"></i>
            </span>
            <h1 class="text-sm sm:text-base font-bold text-slate-900 truncate">{{ __('Onboard New Reseller') }}</h1>
        </div>
        <div class="grid grid-cols-1 sm:flex sm:items-center gap-1.5 shrink-0">
            <a href="{{ route('tenant.resellers.index') }}"
               class="h-[34px] px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>{{ __('Back to Resellers') }}</span>
            </a>
        </div>
    </div>

    {{-- Form --}}
    <form action="{{ route('tenant.resellers.store') }}" method="POST" enctype="multipart/form-data" novalidate class="space-y-3">
        @csrf

        {{-- Section 1: Basic Information & Identity --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200/80 flex items-center gap-2">
                <i class="fas fa-id-card text-cyan-600 text-xs"></i>
                <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700">{{ __('Basic Information & Identity') }}</h2>
            </div>
            <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Reseller Name') }} <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" class="w-full h-[36px] px-3 rounded-lg border @error('name') border-rose-400 @else border-slate-200 @enderror text-xs focus:border-cyan-500 outline-hidden">
                    @error('name') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Code') }} <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" value="{{ old('code') }}" placeholder="e.g. RES-001" class="w-full h-[36px] px-3 rounded-lg border @error('code') border-rose-400 @else border-slate-200 @enderror text-xs font-mono focus:border-cyan-500 outline-hidden">
                    @error('code') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Prefix') }}</label>
                    <input type="text" name="prefix" value="{{ old('prefix') }}" class="w-full h-[36px] px-3 rounded-lg border @error('prefix') border-rose-400 @else border-slate-200 @enderror text-xs font-mono focus:border-cyan-500 outline-hidden">
                    @error('prefix') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Contact Person') }} <span class="text-rose-500">*</span></label>
                    <input type="text" name="contact_person" value="{{ old('contact_person') }}" class="w-full h-[36px] px-3 rounded-lg border @error('contact_person') border-rose-400 @else border-slate-200 @enderror text-xs focus:border-cyan-500 outline-hidden">
                    @error('contact_person') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Mobile') }} <span class="text-rose-500">*</span></label>
                    <input type="text" name="mobile" value="{{ old('mobile') }}" class="w-full h-[36px] px-3 rounded-lg border @error('mobile') border-rose-400 @else border-slate-200 @enderror text-xs font-mono focus:border-cyan-500 outline-hidden">
                    @error('mobile') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Email') }} <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" class="w-full h-[36px] px-3 rounded-lg border @error('email') border-rose-400 @else border-slate-200 @enderror text-xs focus:border-cyan-500 outline-hidden">
                    @error('email') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('ID Card (NID / Passport)') }} <span class="text-rose-500">*</span></label>
                    <input type="text" name="nid_number" value="{{ old('nid_number') }}" placeholder="{{ __('Enter NID or Passport number') }}" class="w-full h-[36px] px-3 rounded-lg border @error('nid_number') border-rose-400 @else border-slate-200 @enderror text-xs font-mono focus:border-cyan-500 outline-hidden">
                    @error('nid_number') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Address') }} <span class="text-rose-500">*</span></label>
                    <input type="text" name="address" value="{{ old('address') }}" class="w-full h-[36px] px-3 rounded-lg border @error('address') border-rose-400 @else border-slate-200 @enderror text-xs focus:border-cyan-500 outline-hidden">
                    @error('address') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Section 2: Billing & Subscription Charges --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200/80 flex items-center gap-2">
                <i class="fas fa-file-invoice-dollar text-cyan-600 text-xs"></i>
                <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700">{{ __('Billing & Subscription Charges') }}</h2>
            </div>
            <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Billing Type') }} <span class="text-rose-500">*</span></label>
                    <select name="billing_type" class="w-full h-[36px] px-3 rounded-lg border border-slate-200 text-xs focus:border-cyan-500 outline-hidden bg-white">
                        <option value="PREPAID_WALLET" {{ old('billing_type') === 'PREPAID_WALLET' ? 'selected' : '' }}>{{ __('Prepaid Wallet') }}</option>
                        <option value="POSTPAID_MONTHLY" {{ old('billing_type') === 'POSTPAID_MONTHLY' ? 'selected' : '' }}>{{ __('Postpaid Monthly') }}</option>
                        <option value="BANDWIDTH_WHOLESALE" {{ old('billing_type') === 'BANDWIDTH_WHOLESALE' ? 'selected' : '' }}>{{ __('Bandwidth Wholesale') }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Commission (%)') }}</label>
                    <input type="number" step="0.01" min="0" max="100" name="commission_rate" value="{{ old('commission_rate', 0) }}" class="w-full h-[36px] px-3 rounded-lg border border-slate-200 text-xs font-mono focus:border-cyan-500 outline-hidden">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Credit Limit') }}</label>
                    <input type="number" step="0.01" min="0" name="credit_limit" value="{{ old('credit_limit', 0) }}" class="w-full h-[36px] px-3 rounded-lg border border-slate-200 text-xs font-mono focus:border-cyan-500 outline-hidden">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Software & Hosting Charge') }}</label>
                    <input type="number" step="0.01" min="0" name="monthly_panel_charge" value="{{ old('monthly_panel_charge', 0) }}" class="w-full h-[36px] px-3 rounded-lg border border-slate-200 text-xs font-mono focus:border-cyan-500 outline-hidden">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Per SMS Selling Price') }}</label>
                    <input type="number" step="0.0001" min="0" name="sms_charge" value="{{ old('sms_charge', 0) }}" class="w-full h-[36px] px-3 rounded-lg border border-slate-200 text-xs font-mono focus:border-cyan-500 outline-hidden">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('SMS per Customer') }}</label>
                    <input type="number" step="1" min="0" name="sms_per_customer" value="{{ old('sms_per_customer', 4) }}" class="w-full h-[36px] px-3 rounded-lg border border-slate-200 text-xs font-mono focus:border-cyan-500 outline-hidden">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Service Charge') }}</label>
                    <input type="number" step="0.01" min="0" name="service_charge" value="{{ old('service_charge', 0) }}" class="w-full h-[36px] px-3 rounded-lg border border-slate-200 text-xs font-mono focus:border-cyan-500 outline-hidden">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Panel Expiry Date') }}</label>
                    <input type="date" name="panel_expiry_date" value="{{ old('panel_expiry_date') }}" class="w-full h-[36px] px-3 rounded-lg border border-slate-200 text-xs font-mono focus:border-cyan-500 outline-hidden">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Panel Billing Status') }}</label>
                    <select name="panel_billing_status" class="w-full h-[36px] px-3 rounded-lg border border-slate-200 text-xs focus:border-cyan-500 outline-hidden bg-white">
                        <option value="ACTIVE" {{ old('panel_billing_status', 'ACTIVE') === 'ACTIVE' ? 'selected' : '' }}>{{ __('Active') }}</option>
                        <option value="GRACE_PERIOD" {{ old('panel_billing_status') === 'GRACE_PERIOD' ? 'selected' : '' }}>{{ __('Grace Period') }}</option>
                        <option value="EXPIRED" {{ old('panel_billing_status') === 'EXPIRED' ? 'selected' : '' }}>{{ __('Expired') }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Status') }} <span class="text-rose-500">*</span></label>
                    <select name="status" class="w-full h-[36px] px-3 rounded-lg border border-slate-200 text-xs focus:border-cyan-500 outline-hidden bg-white">
                        <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>{{ __('Active') }}</option>
                        <option value="suspended" {{ old('status') === 'suspended' ? 'selected' : '' }}>{{ __('Suspended') }}</option>
                        <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Section 3: Branding & Media --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200/80 flex items-center gap-2">
                <i class="fas fa-image text-cyan-600 text-xs"></i>
                <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700">{{ __('Branding & Media') }}</h2>
            </div>
            <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div x-data="{ preview: null }">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Reseller Logo') }} <span class="text-rose-500">*</span></label>
                    <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null" class="w-full h-[36px] px-2.5 py-1.5 rounded-lg border @error('logo') border-rose-400 @else border-slate-200 @enderror text-xs bg-white">
                    @error('logo') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    <div class="mt-2 w-full h-36 rounded-lg border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center overflow-hidden p-2">
                        <template x-if="preview">
                            <img :src="preview" class="max-h-full max-w-full object-contain rounded">
                        </template>
                        <template x-if="!preview">
                            <div class="text-center text-slate-400">
                                <i class="fas fa-image text-2xl mb-1 block"></i>
                                <span class="text-[11px]">{{ __('Logo Preview') }}</span>
                            </div>
                        </template>
                    </div>
                </div>
                <div x-data="{ preview: null }">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Profile Photo') }} <span class="text-rose-500">*</span></label>
                    <input type="file" name="profile_photo" accept=".jpg,.jpeg,.png,.webp" @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null" class="w-full h-[36px] px-2.5 py-1.5 rounded-lg border @error('profile_photo') border-rose-400 @else border-slate-200 @enderror text-xs bg-white">
                    @error('profile_photo') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    <div class="mt-2 w-full h-36 rounded-lg border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center overflow-hidden p-2">
                        <template x-if="preview">
                            <img :src="preview" class="max-h-full max-w-full object-contain rounded">
                        </template>
                        <template x-if="!preview">
                            <div class="text-center text-slate-400">
                                <i class="fas fa-user text-2xl mb-1 block"></i>
                                <span class="text-[11px]">{{ __('Photo Preview') }}</span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 4: Portal Access --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200/80 flex items-center gap-2">
                <i class="fas fa-user-shield text-cyan-600 text-xs"></i>
                <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700">{{ __('Portal Login Account') }} <span class="text-rose-500">*</span></h2>
            </div>
            <div class="p-4">
                <input type="hidden" name="create_portal_user" value="1">
                <div class="max-w-sm">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('Portal Password') }} <span class="text-rose-500">*</span></label>
                    <input type="password" name="portal_password" placeholder="{{ __('Minimum 12 characters') }}" class="w-full h-[36px] px-3 rounded-lg border @error('portal_password') border-rose-400 @else border-slate-200 @enderror bg-white text-xs focus:border-cyan-500 outline-hidden">
                    @error('portal_password') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs px-4 py-3 flex items-center justify-end gap-2">
            <a href="{{ route('tenant.resellers.index') }}" class="h-[36px] px-4 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold inline-flex items-center">{{ __('Cancel') }}</a>
            <button type="submit" class="h-[36px] px-5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-save text-[11px]"></i>
                <span>{{ __('Create Reseller') }}</span>
            </button>
        </div>
    </form>
</div>
@endsection
