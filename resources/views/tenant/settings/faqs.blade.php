@extends('tenant.layouts.app')

@section('title', __('Customer Portal FAQs'))

@section('content')
<div class="space-y-3">
    <div class="bg-white rounded-lg border border-slate-200 p-[5px] sm:p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-8 h-8 rounded-lg bg-cyan-50 text-cyan-600 flex items-center justify-center text-sm flex-shrink-0">
                <i class="fas fa-circle-question"></i>
            </span>
            <h1 class="text-sm sm:text-base font-bold text-slate-800 truncate">{{ __('Customer Portal FAQs') }}</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex items-center gap-1.5">
            @if(!$hasCustomFaqs)
                <form method="POST" action="{{ route('tenant.settings.faqs.import') }}">
                    @csrf
                    <button type="submit" class="w-full h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold whitespace-nowrap cursor-pointer">
                        <i class="fas fa-download mr-1"></i>{{ __('Customize Defaults') }}
                    </button>
                </form>
            @endif
            <button type="button" onclick="openFaqModal()" class="h-[34px] px-3 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold whitespace-nowrap cursor-pointer">
                <i class="fas fa-plus mr-1"></i>{{ __('Add FAQ') }}
            </button>
        </div>
    </div>

    <div class="bg-white rounded-md border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto m-[3px]">
            <table class="saas-table w-full text-xs">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th class="text-left">{{ __('Category') }}</th>
                        <th class="text-left">{{ __('Question (EN)') }}</th>
                        <th class="text-left">{{ __('Question (BN)') }}</th>
                        <th class="text-center no-sort">{{ __('Dashboard') }}</th>
                        <th class="text-center no-sort">{{ __('Status') }}</th>
                        <th class="text-center no-sort">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($faqs as $faq)
                        <tr>
                            <td class="text-center font-mono">{{ $faq->display_order }}</td>
                            <td class="text-left whitespace-nowrap">{{ __($faq->category) }}</td>
                            <td class="text-left max-w-xs truncate">{{ $faq->question_en }}</td>
                            <td class="text-left max-w-xs truncate">{{ $faq->question_bn }}</td>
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
                            <td class="text-center whitespace-nowrap">
                                @if($hasCustomFaqs)
                                    <button type="button"
                                            onclick='openFaqModal(@json($faq))'
                                            class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold cursor-pointer">
                                        {{ __('Edit') }}
                                    </button>
                                    <form method="POST" action="{{ route('tenant.settings.faqs.toggle', $faq) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2 py-1 rounded bg-amber-50 hover:bg-amber-100 text-amber-700 text-[11px] font-semibold cursor-pointer">
                                            {{ $faq->is_active ? __('Disable') : __('Enable') }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('tenant.settings.faqs.destroy', $faq) }}" class="inline" onsubmit="return confirm('{{ __('Delete this FAQ?') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-semibold cursor-pointer">
                                            {{ __('Delete') }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-slate-400">{{ __('Default') }}</span>
                                @endif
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

{{-- Add/Edit FAQ Modal --}}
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
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
@endpush
