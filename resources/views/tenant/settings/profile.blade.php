@extends('tenant.layouts.app')

@section('title', __('Company Profile') . ' - ' . ($tenant->company_name ?? $tenant->name))

@push('styles')
    {{-- Page-specific CSS --}}
@endpush

@section('content')
<div class="space-y-3" x-data="profileManager()">
    
    {{-- 1. TOP HEADER BAR (AGENTS.md Rule 2.A & Mobile Header Card Rule) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white p-[5px] sm:p-3 rounded-md border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-cyan-50 text-cyan-600 border border-cyan-100 flex items-center justify-center text-xs sm:text-sm shadow-2xs flex-shrink-0">
                <i class="fas fa-building"></i>
            </div>
            <h1 class="text-xs sm:text-sm font-bold text-slate-800 tracking-tight truncate">{{ __('Company Profile') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5">
            <a href="{{ route('tenant.settings.profile.print') }}" target="_blank" class="h-[32px] sm:h-[34px] py-0 px-2.5 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] sm:text-xs font-semibold border border-slate-200/80 transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-print text-slate-500 text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Print Profile') }}</span>
            </a>
            @if(auth()->user()?->hasPermission('settings.profile_edit') || auth()->user()?->hasPermission('settings.profile'))
            <button type="submit" form="profileForm" class="h-[32px] sm:h-[34px] py-0 px-3 sm:px-4 bg-cyan-600 hover:bg-cyan-700 text-white rounded-lg text-[11px] sm:text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fas fa-floppy-disk text-[11px] sm:text-xs"></i>
                <span class="truncate">{{ __('Save Changes') }}</span>
            </button>
            @endif
        </div>
    </div>

    {{-- 2. KPI SUMMARY STRIP (Strictly 6 Cards - AGENTS.md Rule 2.B) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
        {{-- Card 1: BTRC Status --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('BTRC Status') }}</span>
                <span class="text-[13px] font-bold font-mono {{ !empty($tenant->btrc_license_no) ? 'text-emerald-600' : 'text-amber-600' }} leading-tight block">
                    {{ $stats['btrc_status'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border {{ !empty($tenant->btrc_license_no) ? 'border-emerald-200 bg-emerald-50 text-emerald-600' : 'border-amber-200 bg-amber-50 text-amber-600' }} flex items-center justify-center flex-shrink-0">
                <i class="fas fa-shield-halved"></i>
            </div>
        </div>

        {{-- Card 2: License Category --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('License Category') }}</span>
                <span class="text-[13px] font-bold font-mono text-indigo-700 leading-tight block truncate">
                    {{ $stats['license_type'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-indigo-200 bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-certificate"></i>
            </div>
        </div>

        {{-- Card 3: Trade License Status --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Trade License') }}</span>
                <span class="text-[13px] font-bold font-mono text-slate-800 leading-tight block truncate">
                    {{ $stats['trade_license'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-slate-200 bg-slate-50 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-file-lines"></i>
            </div>
        </div>

        {{-- Card 4: Helpline Status --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Support Helpline') }}</span>
                <span class="text-[13px] font-bold font-mono text-blue-700 leading-tight block truncate">
                    {{ $stats['support_line'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-blue-200 bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-headset"></i>
            </div>
        </div>

        {{-- Card 5: Currency --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Currency') }}</span>
                <span class="text-[13px] font-bold font-mono text-cyan-700 leading-tight block">
                    {{ $stats['currency_code'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-cyan-200 bg-cyan-50 text-cyan-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-coins"></i>
            </div>
        </div>

        {{-- Card 6: Account Status --}}
        <div class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="min-w-0 pr-1">
                <span class="text-[9px] font-medium uppercase tracking-wider text-slate-500 block truncate">{{ __('Account Status') }}</span>
                <span class="text-[13px] font-bold font-mono text-emerald-600 leading-tight block">
                    {{ $stats['subscription_status'] }}
                </span>
            </div>
            <div class="w-6 h-6 rounded-md text-[10px] border border-emerald-200 bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-circle-check"></i>
            </div>
        </div>
    </div>

    {{-- 3. NAVIGATION TABS (4 Production Sections) --}}
    <div class="flex items-center gap-1 border-b border-slate-200 bg-white px-3 pt-2 rounded-t-lg overflow-x-auto">
        <button type="button" 
                @click="activeTab = 'identity'"
                class="h-[36px] px-3.5 text-xs font-semibold rounded-t-lg transition border-b-2 cursor-pointer flex items-center gap-1.5 whitespace-nowrap"
                :class="activeTab === 'identity' ? 'border-cyan-600 text-cyan-700 bg-cyan-50/50' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50'">
            <i class="fas fa-id-card text-xs"></i>
            <span>{{ __('1. Identity & Branding') }}</span>
        </button>
        <button type="button" 
                @click="activeTab = 'regulatory'"
                class="h-[36px] px-3.5 text-xs font-semibold rounded-t-lg transition border-b-2 cursor-pointer flex items-center gap-1.5 whitespace-nowrap"
                :class="activeTab === 'regulatory' ? 'border-cyan-600 text-cyan-700 bg-cyan-50/50' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50'">
            <i class="fas fa-file-contract text-xs"></i>
            <span>{{ __('2. BTRC & Legal Info') }}</span>
        </button>
        <button type="button" 
                @click="activeTab = 'contact'"
                class="h-[36px] px-3.5 text-xs font-semibold rounded-t-lg transition border-b-2 cursor-pointer flex items-center gap-1.5 whitespace-nowrap"
                :class="activeTab === 'contact' ? 'border-cyan-600 text-cyan-700 bg-cyan-50/50' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50'">
            <i class="fas fa-address-book text-xs"></i>
            <span>{{ __('3. Contact & Office') }}</span>
        </button>
        <button type="button" 
                @click="activeTab = 'billing'"
                class="h-[36px] px-3.5 text-xs font-semibold rounded-t-lg transition border-b-2 cursor-pointer flex items-center gap-1.5 whitespace-nowrap"
                :class="activeTab === 'billing' ? 'border-cyan-600 text-cyan-700 bg-cyan-50/50' : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50'">
            <i class="fas fa-receipt text-xs"></i>
            <span>{{ __('4. Invoicing & Currency') }}</span>
        </button>
    </div>

    {{-- 4. PROFILE CONFIGURATION FORM --}}
    <form id="profileForm" action="{{ route('tenant.settings.profile.update') }}" method="POST" enctype="multipart/form-data" novalidate class="space-y-3">
        @csrf

        {{-- TAB 1: COMPANY IDENTITY & BRANDING --}}
        <div x-show="activeTab === 'identity'" class="bg-white p-5 rounded-b-lg border border-t-0 border-slate-200 shadow-xs space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Brand / Display Name --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Brand / Trading Name') }} *</label>
                    <input type="text" name="name" value="{{ old('name', $tenant->name) }}" required class="h-[34px] w-full bg-slate-50 border @error('name') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 @else border-slate-200 @enderror rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Shown on top navigation bar, customer portal, and SMS messages.') }}</span>
                    @error('name') <span class="text-rose-500 text-[11px] mt-0.5 block">{{ $message }}</span> @enderror
                </div>

                {{-- Registered Legal Company Name --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Registered Legal Corporate Name') }} *</label>
                    <input type="text" name="company_name" value="{{ old('company_name', $tenant->company_name) }}" required class="h-[34px] w-full bg-slate-50 border @error('company_name') border-rose-400 ring-1 ring-rose-100 bg-rose-50/30 @else border-slate-200 @enderror rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Full legal name printed on invoices, money receipts, and official reports.') }}</span>
                    @error('company_name') <span class="text-rose-500 text-[11px] mt-0.5 block">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Tenant Slug / Subdomain (Readonly) --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('System Workspace URL') }}</label>
                    <div class="flex items-center">
                        <span class="h-[34px] bg-slate-100 border border-r-0 border-slate-200 text-slate-500 text-xs px-3 flex items-center rounded-l-lg font-mono">https://</span>
                        <input type="text" readonly value="{{ $tenant->domain ?: request()->getHost() }}" class="h-[34px] w-full bg-slate-100 border border-slate-200 rounded-r-lg text-xs px-3 font-mono text-slate-600 focus:outline-hidden cursor-not-allowed">
                    </div>
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Dedicated secure login URL for your staff and customers.') }}</span>
                </div>

                {{-- Official Website URL --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Official Website URL') }}</label>
                    <input type="url" name="website" value="{{ old('website', $tenant->website) }}" placeholder="https://yourdomain.com" class="h-[34px] w-full bg-slate-50 border @error('website') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition font-mono">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Your public company website link (optional).') }}</span>
                    @error('website') <span class="text-rose-600 text-[11px] mt-0.5 block">{{ $message }}</span> @enderror
                </div>
            </div>

            {{-- Logos & Favicon Upload Grid --}}
            <div class="pt-3 border-t border-slate-100 grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Company Logo Upload --}}
                <div class="p-3.5 bg-slate-50 rounded-lg border border-slate-200/80 flex items-start gap-4">
                    <div class="w-16 h-16 rounded-lg bg-white border border-slate-200 flex items-center justify-center p-1.5 shadow-2xs overflow-hidden flex-shrink-0">
                        @if($tenant->logo && (\Illuminate\Support\Facades\Storage::disk('public')->exists($tenant->logo) || file_exists(public_path('storage/' . $tenant->logo))))
                            <img src="{{ asset('storage/' . $tenant->logo) }}" alt="{{ __('Logo') }}" class="max-h-full max-w-full object-contain">
                        @else
                            <div class="text-center text-slate-400">
                                <i class="fas fa-image text-xl block mb-0.5"></i>
                                <span class="text-[8px] uppercase font-bold">{{ __('No Logo') }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="space-y-1.5 flex-1 min-w-0">
                        <span class="text-xs font-bold text-slate-800 block">{{ __('Company Logo') }}</span>
                        <span class="text-[10px] text-slate-500 block">{{ __('PNG, JPG, or WebP recommended (Max 2MB).') }}</span>
                        <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" class="block w-full text-[11px] text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-[11px] file:font-semibold file:bg-cyan-50 file:text-cyan-700 hover:file:bg-cyan-100 cursor-pointer">
                        @error('logo') <span class="text-rose-600 text-[11px] block">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- Favicon Upload --}}
                <div class="p-3.5 bg-slate-50 rounded-lg border border-slate-200/80 flex items-start gap-4">
                    <div class="w-16 h-16 rounded-lg bg-white border border-slate-200 flex items-center justify-center p-1.5 shadow-2xs overflow-hidden flex-shrink-0">
                        @if($tenant->favicon && (\Illuminate\Support\Facades\Storage::disk('public')->exists($tenant->favicon) || file_exists(public_path('storage/' . $tenant->favicon))))
                            <img src="{{ asset('storage/' . $tenant->favicon) }}" alt="{{ __('Favicon') }}" class="w-8 h-8 object-contain">
                        @else
                            <div class="text-center text-slate-400">
                                <i class="fas fa-globe text-xl block mb-0.5"></i>
                                <span class="text-[8px] uppercase font-bold">{{ __('Icon') }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="space-y-1.5 flex-1 min-w-0">
                        <span class="text-xs font-bold text-slate-800 block">{{ __('Browser Tab Icon (Favicon)') }}</span>
                        <span class="text-[10px] text-slate-500 block">{{ __('Square ICO, PNG, or WebP icon for browser tabs (Max 1MB).') }}</span>
                        <input type="file" name="favicon" accept="image/x-icon,image/png,image/webp" class="block w-full text-[11px] text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-[11px] file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                        @error('favicon') <span class="text-rose-600 text-[11px] block">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 2: BTRC & LEGAL INFO --}}
        <div x-show="activeTab === 'regulatory'" class="bg-white p-5 rounded-b-lg border border-t-0 border-slate-200 shadow-xs space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- BTRC License Number --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('BTRC License Number') }}</label>
                    <input type="text" name="btrc_license_no" value="{{ old('btrc_license_no', $tenant->btrc_license_no) }}" placeholder="{{ __('Enter BTRC license number') }}" class="h-[34px] w-full bg-slate-50 border @error('btrc_license_no') border-rose-500 @else border-slate-200 @enderror rounded-lg text-xs px-3 font-mono text-indigo-700 font-bold focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Official ISP license registration code issued by BTRC.') }}</span>
                    @error('btrc_license_no') <span class="text-rose-600 text-[11px] mt-0.5 block">{{ $message }}</span> @enderror
                </div>

                {{-- BTRC License Category --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('BTRC License Category') }}</label>
                    <select name="btrc_license_type" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition cursor-pointer">
                        <option value="Nationwide ISP" {{ old('btrc_license_type', $tenant->btrc_license_type) === 'Nationwide ISP' ? 'selected' : '' }}>{{ __('Nationwide ISP (All Bangladesh)') }}</option>
                        <option value="Divisional ISP" {{ old('btrc_license_type', $tenant->btrc_license_type) === 'Divisional ISP' ? 'selected' : '' }}>{{ __('Divisional ISP') }}</option>
                        <option value="District / Zonal ISP" {{ old('btrc_license_type', $tenant->btrc_license_type) === 'District / Zonal ISP' ? 'selected' : '' }}>{{ __('District / Zonal ISP') }}</option>
                        <option value="Category-A ISP" {{ old('btrc_license_type', $tenant->btrc_license_type) === 'Category-A ISP' ? 'selected' : '' }}>{{ __('Category-A ISP') }}</option>
                        <option value="Category-B ISP" {{ old('btrc_license_type', $tenant->btrc_license_type) === 'Category-B ISP' ? 'selected' : '' }}>{{ __('Category-B ISP') }}</option>
                        <option value="Category-C ISP" {{ old('btrc_license_type', $tenant->btrc_license_type) === 'Category-C ISP' ? 'selected' : '' }}>{{ __('Category-C ISP') }}</option>
                    </select>
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Select your ISP operating regulatory license tier.') }}</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Trade License Number --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Trade License Number') }}</label>
                    <input type="text" name="trade_license_no" value="{{ old('trade_license_no', $tenant->trade_license_no) }}" placeholder="{{ __('e.g. TRAD/DNCC/019284/2022') }}" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Local City Corporation or Municipal trade license number.') }}</span>
                </div>

                {{-- TIN / BIN Tax Identification --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('TIN / BIN / VAT Registration Number') }}</label>
                    <input type="text" name="tin_bin_no" value="{{ old('tin_bin_no', $tenant->tin_bin_no) }}" placeholder="{{ __('e.g. BIN-003918274-0102') }}" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Taxpayer & VAT registration number for customer billing.') }}</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                {{-- Authorized Signatory / MD Name --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Authorized Contact / Proprietor Name') }}</label>
                    <input type="text" name="contact_person" value="{{ old('contact_person', $tenant->contact_person) }}" placeholder="{{ __('e.g. Salzar Rahman') }}" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Name of the business owner or managing director.') }}</span>
                </div>

                {{-- Signatory Designation --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Official Designation') }}</label>
                    <input type="text" name="contact_person_designation" value="{{ old('contact_person_designation', $tenant->contact_person_designation) }}" placeholder="{{ __('e.g. Managing Director / CEO') }}" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Designation printed on official letters and certifications.') }}</span>
                </div>
            </div>
        </div>

        {{-- TAB 3: CONTACT & OFFICE ADDRESS --}}
        <div x-show="activeTab === 'contact'" class="bg-white p-5 rounded-b-lg border border-t-0 border-slate-200 shadow-xs space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Primary Contact Phone --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Primary Phone Number') }} *</label>
                    <input type="text" name="phone" value="{{ old('phone', $tenant->phone) }}" required class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Main operational telephone number.') }}</span>
                </div>

                {{-- Primary Official Email --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Primary Official Email') }} *</label>
                    <input type="email" name="email" value="{{ old('email', $tenant->email) }}" required class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Main address for administrative alerts and system emails.') }}</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                {{-- 24/7 Support Hotline --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('24/7 Support Helpline') }}</label>
                    <input type="text" name="support_hotline" value="{{ old('support_hotline', $tenant->support_hotline) }}" placeholder="{{ __('e.g. 09611-889900') }}" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono text-cyan-800 font-bold focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Printed prominently on customer invoices and receipts.') }}</span>
                </div>

                {{-- Billing Department Phone --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Billing Department Phone') }}</label>
                    <input type="text" name="billing_phone" value="{{ old('billing_phone', $tenant->billing_phone) }}" placeholder="{{ __('e.g. 01819-001133') }}" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Direct contact line for accounts and bill collections.') }}</span>
                </div>

                {{-- Billing Department Email --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Billing Department Email') }}</label>
                    <input type="email" name="billing_email" value="{{ old('billing_email', $tenant->billing_email) }}" placeholder="{{ __('e.g. billing@yourdomain.com') }}" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Target email for receiving payment confirmation notices.') }}</span>
                </div>
            </div>

            {{-- Full Corporate Physical Address --}}
            <div>
                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Corporate Physical Office Address') }} *</label>
                <textarea name="address" required rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs p-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition leading-relaxed">{{ old('address', $tenant->address) }}</textarea>
                <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Full office address printed on customer bills, cash receipts, and official letters.') }}</span>
            </div>
        </div>

        {{-- TAB 4: INVOICING, CURRENCY & LOCALIZATION --}}
        <div x-show="activeTab === 'billing'" class="bg-white p-5 rounded-b-lg border border-t-0 border-slate-200 shadow-xs space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                {{-- Currency Code --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Currency Code') }}</label>
                    <input type="text" name="currency_code" value="{{ old('currency_code', $tenant->currency_code ?? 'BDT') }}" placeholder="{{ $tenant->currency_code ?? 'BDT' }}" maxlength="10" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono uppercase text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Standard ISO Currency (e.g. BDT, USD).') }}</span>
                </div>

                {{-- Currency Symbol --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Currency Symbol') }}</label>
                    <input type="text" name="currency_symbol" value="{{ old('currency_symbol', $currencySymbol ?? ($tenant->currency_symbol ?? '৳')) }}" placeholder="{{ $currencySymbol ?? '৳' }}" maxlength="10" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 font-mono font-bold text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Prefix symbol for customer bills & reports (e.g. :symbol or $).', ['symbol' => $currencySymbol ?? '৳']) }}</span>
                </div>

                {{-- Timezone --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Operational Timezone') }}</label>
                    <select name="timezone" class="h-[34px] w-full bg-slate-50 border border-slate-200 rounded-lg text-xs px-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition cursor-pointer">
                        <option value="Asia/Dhaka" {{ old('timezone', $tenant->timezone) === 'Asia/Dhaka' ? 'selected' : '' }}>{{ __('Asia/Dhaka (GMT+6 - Bangladesh Standard Time)') }}</option>
                        <option value="UTC" {{ old('timezone', $tenant->timezone) === 'UTC' ? 'selected' : '' }}>{{ __('UTC (Coordinated Universal Time)') }}</option>
                        <option value="Asia/Kolkata" {{ old('timezone', $tenant->timezone) === 'Asia/Kolkata' ? 'selected' : '' }}>{{ __('Asia/Kolkata (GMT+5:30)') }}</option>
                        <option value="Asia/Singapore" {{ old('timezone', $tenant->timezone) === 'Asia/Singapore' ? 'selected' : '' }}>{{ __('Asia/Singapore (GMT+8)') }}</option>
                    </select>
                    <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('Used for cron schedules, auto-billing, and invoice dates.') }}</span>
                </div>
            </div>

            {{-- Invoice Footer Notes & Terms --}}
            <div>
                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('Invoice Footer Terms & Conditions / Payment Notes') }}</label>
                <textarea name="invoice_footer_notes" rows="4" placeholder="{{ __("Enter instructions printed on bottom of invoices, e.g. 'Pay your bill before the 10th of each month to avoid auto-disconnection. For queries call our 24/7 hotline 09611-XXXXXX.'") }}" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-xs p-3 focus:bg-white focus:border-cyan-500 focus:outline-hidden transition leading-relaxed">{{ old('invoice_footer_notes', $tenant->invoice_footer_notes) }}</textarea>
                <span class="text-[10px] text-slate-400 mt-0.5 block">{{ __('This note will appear at the bottom of all customer bills, PDF statements, and receipts.') }}</span>
            </div>
        </div>

        {{-- Centered Submit Action Bar --}}
        <div class="bg-white p-3.5 rounded-lg border border-slate-200 shadow-xs flex items-center justify-between gap-3">
            <span class="text-xs text-slate-500">{{ __('All updates apply instantly across customer invoices, money receipts, and portals.') }}</span>
            @if(auth()->user()?->hasPermission('settings.profile_edit') || auth()->user()?->hasPermission('settings.profile'))
            <button type="submit" class="h-[34px] py-0 px-5 bg-cyan-600 hover:bg-cyan-700 text-white font-semibold text-xs rounded-lg shadow-xs transition flex items-center gap-2 cursor-pointer whitespace-nowrap">
                <i class="fas fa-floppy-disk text-xs"></i>
                <span>{{ __('Save Changes') }}</span>
            </button>
            @endif
        </div>
    </form>

</div>
@endsection

@push('scripts')
<script>
    @php
        $initialProfileTab = 'identity';
        if ($errors->hasAny(['btrc_license_no', 'btrc_license_type', 'trade_license_no', 'tin_bin_no'])) {
            $initialProfileTab = 'regulatory';
        } elseif ($errors->hasAny(['phone', 'email', 'support_hotline', 'billing_phone', 'billing_email', 'address', 'contact_person', 'contact_person_designation'])) {
            $initialProfileTab = 'contact';
        } elseif ($errors->hasAny(['currency_code', 'currency_symbol', 'timezone', 'invoice_footer_notes'])) {
            $initialProfileTab = 'billing';
        }
    @endphp
    function profileManager() {
        return {
            activeTab: @js($initialProfileTab),
        };
    }
</script>
@endpush
