@extends('tenant.layouts.app')

@section('title', __('Customer Portal FAQs'))

@section('content')
<div class="space-y-3">
    {{-- 1. Header Card --}}
    <div class="bg-white rounded-lg border border-slate-200 p-[5px] sm:p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-8 h-8 rounded-md bg-cyan-50 text-cyan-600 flex items-center justify-center text-sm flex-shrink-0">
                <i class="fas fa-circle-question"></i>
            </span>
            <h1 class="text-sm sm:text-base font-bold text-slate-800 truncate">{{ __('Customer Portal FAQs') }}</h1>
        </div>
        @if($canManageFaqs ?? false)
            <div class="grid grid-cols-1 sm:flex items-center gap-1.5">
                <form method="POST" action="{{ route('tenant.settings.faqs.public-payment-otp') }}" class="h-[34px] inline-flex items-center gap-2 rounded-md border {{ $publicPaymentOtpEnabled ? 'border-emerald-200 bg-emerald-50' : 'border-rose-200 bg-rose-50' }} px-2">
                    @csrf
                    <span class="text-[10px] font-bold {{ $publicPaymentOtpEnabled ? 'text-emerald-700' : 'text-rose-700' }} whitespace-nowrap">{{ __('Payment OTP') }}</span>
                    <input type="hidden" name="public_payment_otp_enabled" value="0">
                    <button type="submit" name="public_payment_otp_enabled" value="{{ $publicPaymentOtpEnabled ? '0' : '1' }}" class="text-[10px] font-bold underline whitespace-nowrap {{ $publicPaymentOtpEnabled ? 'text-emerald-700' : 'text-rose-700' }}">{{ $publicPaymentOtpEnabled ? __('Enabled') : __('Disabled') }}</button>
                </form>
                <button type="button" onclick="openFaqModal()"
                        class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold whitespace-nowrap inline-flex items-center justify-center gap-1.5 cursor-pointer">
                    <i class="fas fa-plus text-[11px]"></i>
                    <span>{{ __('Add FAQ') }}</span>
                </button>
            </div>
        @endif
    </div>

    {{-- 2. KPI Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        <div class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-2xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ __('Total FAQs') }}</p>
                <p class="text-base font-extrabold font-mono text-slate-800">{{ $kpis['total'] }}</p>
            </div>
            <span class="w-8 h-8 rounded-md bg-slate-100 text-slate-600 flex items-center justify-center text-xs flex-shrink-0"><i class="fas fa-list"></i></span>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-2xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ __('Active') }}</p>
                <p class="text-base font-extrabold font-mono text-emerald-700">{{ $kpis['active'] }}</p>
            </div>
            <span class="w-8 h-8 rounded-md bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs flex-shrink-0"><i class="fas fa-circle-check"></i></span>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-2xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ __('Dashboard') }}</p>
                <p class="text-base font-extrabold font-mono text-cyan-700">{{ $kpis['dashboard'] }}</p>
            </div>
            <span class="w-8 h-8 rounded-md bg-cyan-50 text-cyan-600 flex items-center justify-center text-xs flex-shrink-0"><i class="fas fa-star"></i></span>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-2xs flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ __('Inactive') }}</p>
                <p class="text-base font-extrabold font-mono text-rose-700">{{ $kpis['inactive'] }}</p>
            </div>
            <span class="w-8 h-8 rounded-md bg-rose-50 text-rose-600 flex items-center justify-center text-xs flex-shrink-0"><i class="fas fa-circle-pause"></i></span>
        </div>
    </div>

    {{-- 3. Filter Toolbar (Rule 5) --}}
    <form method="GET" action="{{ route('tenant.settings.faqs.index') }}" class="bg-white rounded-lg border border-slate-200 p-2.5 shadow-2xs">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
            <div class="md:col-span-4">
                <input type="search" name="search" value="{{ request('search') }}"
                       aria-label="{{ __('Search') }}"
                       placeholder="{{ __('Search question or category...') }}"
                       class="w-full h-[34px] px-3 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:border-cyan-500 text-xs text-slate-800 outline-none">
            </div>
            <div class="md:col-span-3">
                <select name="category" aria-label="{{ __('Category') }}" class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:border-cyan-500 text-xs text-slate-800 outline-none">
                    <option value="">{{ __('All Categories') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ __($cat) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="status" aria-label="{{ __('Status') }}" class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:border-cyan-500 text-xs text-slate-800 outline-none">
                    <option value="">{{ __('All Status') }}</option>
                    <option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactive') }}</option>
                    <option value="dashboard" @selected(request('status') === 'dashboard')>{{ __('Dashboard') }}</option>
                </select>
            </div>
            <div class="md:col-span-1">
                <select name="per_page" aria-label="{{ __('Per Page') }}" class="w-full h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 focus:bg-white focus:border-cyan-500 text-xs text-slate-800 outline-none">
                    @foreach([10, 15, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2 flex items-center gap-1.5">
                <button type="submit" class="flex-1 h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold cursor-pointer">{{ __('Filter') }}</button>
                <a href="{{ route('tenant.settings.faqs.index') }}" class="flex-1 h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center justify-center">{{ __('Reset') }}</a>
            </div>
        </div>
    </form>

    {{-- 4. Standard Table (Rule 6) --}}
    <div class="bg-white rounded-md border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto m-[3px]">
            <table class="saas-table w-full text-xs">
                <thead>
                    <tr>
                        <th class="text-center whitespace-nowrap">{{ __('Order') }}</th>
                        <th class="text-center whitespace-nowrap">{{ __('Category') }}</th>
                        <th class="text-center whitespace-nowrap">{{ __('Question (EN)') }}</th>
                        <th class="text-center whitespace-nowrap">{{ __('Question (BN)') }}</th>
                        <th class="text-center whitespace-nowrap no-sort">{{ __('Dashboard') }}</th>
                        <th class="text-center whitespace-nowrap no-sort">{{ __('Status') }}</th>
                        <th class="text-center whitespace-nowrap no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($faqs as $faq)
                        <tr class="whitespace-nowrap">
                            <td class="text-center font-mono">{{ $faq->display_order }}</td>
                            <td class="text-left">{{ __($faq->category) }}</td>
                            <td class="text-left max-w-[220px] truncate" title="{{ $faq->question_en }}">{{ $faq->question_en }}</td>
                            <td class="text-left max-w-[220px] truncate" title="{{ $faq->question_bn }}">{{ $faq->question_bn }}</td>
                            <td class="text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $faq->show_on_dashboard ? 'bg-cyan-50 text-cyan-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $faq->show_on_dashboard ? __('Yes') : __('No') }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $faq->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $faq->is_active ? __('Active') : __('Inactive') }}
                                </span>
                            </td>
                            <td class="text-center">
                                <button type="button"
                                        onclick='openFaqActionDrawer(event, @json($faq))'
                                        aria-label="{{ __('Actions') }}"
                                        class="w-7 h-7 rounded-md hover:bg-slate-100 text-slate-500 hover:text-slate-800 inline-flex items-center justify-center cursor-pointer">
                                    <i class="fas fa-ellipsis-vertical text-xs"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-6 text-slate-500">{{ __('No FAQs found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($faqs->hasPages())
            <div class="px-3 py-2 border-t border-slate-100">{{ $faqs->links() }}</div>
        @endif
    </div>
</div>

@if($canManageFaqs ?? false)
{{-- Global Floating 3-Dot Action Drawer (Rule 6) --}}
<div id="faq-action-drawer" class="hidden fixed z-50 w-44 rounded-lg bg-white border border-slate-200 shadow-lg py-1 text-xs">
    <button type="button" id="drawer-edit-btn" class="w-full px-3 py-1.5 text-left hover:bg-slate-50 text-slate-700 flex items-center gap-2 cursor-pointer">
        <i class="fas fa-pen text-[11px] text-cyan-600 w-3.5"></i><span>{{ __('Edit') }}</span>
    </button>
    <form id="drawer-toggle-form" method="POST" action="">
        @csrf
        <button type="submit" id="drawer-toggle-btn" class="w-full px-3 py-1.5 text-left hover:bg-slate-50 text-slate-700 flex items-center gap-2 cursor-pointer">
            <i class="fas fa-power-off text-[11px] text-amber-600 w-3.5"></i><span id="drawer-toggle-label">{{ __('Disable') }}</span>
        </button>
    </form>
    <form id="drawer-delete-form" method="POST" action="" onsubmit="return confirm('{{ __('Delete this FAQ?') }}')">
        @csrf
        @method('DELETE')
        <button type="submit" class="w-full px-3 py-1.5 text-left hover:bg-rose-50 text-rose-700 flex items-center gap-2 cursor-pointer">
            <i class="fas fa-trash text-[11px] w-3.5"></i><span>{{ __('Delete') }}</span>
        </button>
    </form>
</div>
@else
<div id="faq-action-drawer" class="hidden fixed z-50 w-40 rounded-lg bg-white border border-slate-200 shadow-lg py-1 text-xs">
    <div class="px-3 py-1.5 text-slate-400 text-[11px]">{{ __('View Only') }}</div>
</div>
@endif

{{-- Add/Edit FAQ Modal (Rule 7) --}}
<div id="faq-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/45 p-4">
    <div class="w-full max-w-lg rounded-xl bg-white border border-slate-200 shadow-xl overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 id="faq-modal-title" class="text-sm font-bold text-slate-800">{{ __('Add FAQ') }}</h3>
            <button type="button" onclick="closeFaqModal()" class="text-slate-400 hover:text-slate-700 cursor-pointer"><i class="fas fa-times"></i></button>
        </div>
        <form id="faq-form" method="POST" action="{{ route('tenant.settings.faqs.store') }}" class="p-4 space-y-3 text-xs">
            @csrf
            <input type="hidden" id="faq-method" name="_method" value="POST" disabled>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Category') }}</label>
                    <select id="faq-category" name="category" required class="w-full h-[34px] px-2.5 rounded-md border border-slate-300">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ __($cat) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Display Order') }}</label>
                    <input id="faq-order" name="display_order" type="number" min="0" value="0" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('Question (English)') }}</label>
                <input id="faq-q-en" name="question_en" type="text" required maxlength="255" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('Question (Bangla)') }}</label>
                <input id="faq-q-bn" name="question_bn" type="text" required maxlength="255" class="w-full h-[34px] px-2.5 rounded-md border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('Answer (English)') }}</label>
                <textarea id="faq-a-en" name="answer_en" rows="2" required class="w-full p-2.5 rounded-md border border-slate-300"></textarea>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('Answer (Bangla)') }}</label>
                <textarea id="faq-a-bn" name="answer_bn" rows="2" required class="w-full p-2.5 rounded-md border border-slate-300"></textarea>
            </div>
            <div class="flex items-center gap-4 pt-1">
                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                    <input id="faq-dashboard" name="show_on_dashboard" type="checkbox" value="1" class="rounded border-slate-300">
                    <span>{{ __('Show on Dashboard') }}</span>
                </label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                    <input id="faq-active" name="is_active" type="checkbox" value="1" checked class="rounded border-slate-300">
                    <span>{{ __('Active') }}</span>
                </label>
            </div>
            <div class="pt-2 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeFaqModal()" class="h-[34px] px-3 rounded-md border border-slate-200 bg-white text-slate-700 font-semibold cursor-pointer">{{ __('Cancel') }}</button>
                <button type="submit" class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white font-semibold cursor-pointer">{{ __('Save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
var activeFaqForDrawer = null;

function openFaqActionDrawer(event, faq) {
    event.stopPropagation();
    activeFaqForDrawer = faq;
    var drawer = document.getElementById('faq-action-drawer');
    var rect = event.currentTarget.getBoundingClientRect();

    document.getElementById('drawer-toggle-form').action = @json(url('/admin/settings/faqs')) + '/' + faq.id + '/toggle';
    document.getElementById('drawer-toggle-label').textContent = faq.is_active ? @json(__('Disable')) : @json(__('Enable'));
    document.getElementById('drawer-delete-form').action = @json(url('/admin/settings/faqs')) + '/' + faq.id;

    drawer.classList.remove('hidden');
    var top = Math.min(window.innerHeight - drawer.offsetHeight - 8, rect.bottom + 4);
    var left = Math.max(8, rect.right - drawer.offsetWidth);
    drawer.style.top = top + 'px';
    drawer.style.left = left + 'px';
}

function closeFaqActionDrawer() {
    var drawer = document.getElementById('faq-action-drawer');
    if (drawer) drawer.classList.add('hidden');
}

document.getElementById('drawer-edit-btn')?.addEventListener('click', function () {
    var faq = activeFaqForDrawer;
    closeFaqActionDrawer();
    if (faq) openFaqModal(faq);
});

document.addEventListener('click', closeFaqActionDrawer);
window.addEventListener('scroll', closeFaqActionDrawer, true);
window.addEventListener('resize', closeFaqActionDrawer);
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeFaqActionDrawer();
        closeFaqModal();
    }
});

function openFaqModal(faq) {
    var modal = document.getElementById('faq-modal');
    var form = document.getElementById('faq-form');
    var method = document.getElementById('faq-method');
    var title = document.getElementById('faq-modal-title');

    if (faq) {
        title.textContent = @json(__('Edit FAQ'));
        form.action = @json(url('/admin/settings/faqs')) + '/' + faq.id;
        method.disabled = false;
        method.value = 'PUT';
        document.getElementById('faq-category').value = faq.category;
        document.getElementById('faq-order').value = faq.display_order || 0;
        document.getElementById('faq-q-en').value = faq.question_en;
        document.getElementById('faq-q-bn').value = faq.question_bn;
        document.getElementById('faq-a-en').value = faq.answer_en;
        document.getElementById('faq-a-bn').value = faq.answer_bn;
        document.getElementById('faq-dashboard').checked = !!faq.show_on_dashboard;
        document.getElementById('faq-active').checked = !!faq.is_active;
    } else {
        title.textContent = @json(__('Add FAQ'));
        form.action = @json(route('tenant.settings.faqs.store'));
        method.disabled = true;
        form.reset();
        document.getElementById('faq-active').checked = true;
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeFaqModal() {
    var modal = document.getElementById('faq-modal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}
</script>
@endpush
