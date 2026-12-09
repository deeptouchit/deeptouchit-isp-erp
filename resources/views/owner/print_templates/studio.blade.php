@extends('owner.layouts.app')

@section('page-title', $isEdit ? ('Edit Template: ' . $template->name) : 'Create Print Template')

@section('content')
<div class="space-y-3"
     x-data="printTemplateStudio()"
     x-init="init()">

    <!-- Top Action Bar -->
    <div class="bg-white rounded-md border border-slate-200 p-2.5 flex flex-wrap items-center justify-between gap-2 shadow-2xs">
        <div class="flex items-center gap-2">
            <a href="{{ route('owner.settings.print-templates') }}"
               class="h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200 inline-flex items-center gap-1.5 transition">
                <i class="fas fa-arrow-left text-[11px]"></i>
                <span>{{ __('Back to Templates') }}</span>
            </a>
            <span class="text-xs font-bold text-slate-800">{{ $isEdit ? $template->name : __('New Print Template') }}</span>
        </div>

        <div class="flex items-center gap-2">
            <button type="button"
                    @click="refreshPreview()"
                    class="h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200 inline-flex items-center gap-1.5 cursor-pointer transition">
                <i class="fas fa-rotate text-[11px]" :class="previewLoading ? 'fa-spin text-cyan-600' : 'text-slate-500'"></i>
                <span>{{ __('Refresh Preview') }}</span>
            </button>
            @if($isEdit)
                <a href="{{ route('owner.settings.print-templates.preview-saved', $template) }}"
                   target="_blank"
                   rel="noopener"
                   class="h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200 inline-flex items-center gap-1.5 transition">
                    <i class="fas fa-up-right-from-square text-[11px] text-slate-500"></i>
                    <span>{{ __('Open in New Tab') }}</span>
                </a>
            @endif
            <button type="submit"
                    form="printTemplateForm"
                    class="h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold shadow-xs inline-flex items-center gap-1.5 cursor-pointer transition">
                <i class="fas fa-save text-[11px]"></i>
                <span>{{ $isEdit ? __('Save Changes') : __('Create Template') }}</span>
            </button>
        </div>
    </div>

    <!-- Split-Screen Studio -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">

        <!-- Left: Designer & Configuration Form -->
        <form id="printTemplateForm"
              method="POST"
              action="{{ $isEdit ? route('owner.settings.print-templates.update', $template) : route('owner.settings.print-templates.store') }}"
              class="lg:col-span-5 bg-white rounded-md border border-slate-200 p-3.5 space-y-3 shadow-2xs">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            @if($errors->any())
                <div class="p-2.5 rounded-md bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Template Name') }} *</label>
                    <input type="text" name="name" x-model="form.name" required
                           placeholder="e.g. Corporate Blue Invoice"
                           class="w-full h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Document Type') }} *</label>
                    <select name="document_type" x-model="form.document_type" @change="schedulePreview()"
                            class="w-full h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs text-slate-800">
                        @foreach($documentTypes as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">{{ __('Design Mode') }} *</label>
                    <select name="design_mode" x-model="form.design_mode" @change="schedulePreview()"
                            class="w-full h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs text-slate-800">
                        @foreach($designModes as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Visual Settings (Always available for colors/paper/toggles) -->
            <div class="border-t border-slate-100 pt-3 space-y-2.5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('Layout & Visual Theme') }}</div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <div>
                        <label class="block text-[10.5px] font-semibold text-slate-600 mb-1">{{ __('Accent Color') }}</label>
                        <input type="color" name="accent_color" x-model="form.accent_color" @input="schedulePreview()"
                               class="w-full h-[34px] p-0.5 rounded-sm border border-slate-200 bg-white cursor-pointer">
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-semibold text-slate-600 mb-1">{{ __('Header Style') }}</label>
                        <select name="header_style" x-model="form.header_style" @change="schedulePreview()"
                                class="w-full h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs">
                            <option value="compact_split">Compact Split</option>
                            <option value="centered">Centered</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-semibold text-slate-600 mb-1">{{ __('Paper Size') }}</label>
                        <select name="paper_size" x-model="form.paper_size" @change="schedulePreview()"
                                class="w-full h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs">
                            <option value="a4">A4 Standard</option>
                            <option value="letter">Letter</option>
                            <option value="thermal_80">80mm Thermal</option>
                            <option value="thermal_58">58mm Thermal</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-semibold text-slate-600 mb-1">{{ __('Font Size (px)') }}</label>
                        <input type="number" step="0.5" min="10" max="16" name="font_size" x-model="form.font_size" @input="schedulePreview()"
                               class="w-full h-[34px] px-2 rounded-sm border border-slate-200 bg-slate-50 text-xs font-mono">
                    </div>
                </div>

                <div x-show="form.design_mode === 'visual'" class="space-y-2.5">
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 pt-1 text-xs">
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="show_logo" value="1" x-model="form.show_logo" @change="schedulePreview()" class="rounded border-slate-300 text-cyan-600">
                            <span>{{ __('Show Logo') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="show_address" value="1" x-model="form.show_address" @change="schedulePreview()" class="rounded border-slate-300 text-cyan-600">
                            <span>{{ __('Full Address') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="show_verify_code" value="1" x-model="form.show_verify_code" @change="schedulePreview()" class="rounded border-slate-300 text-cyan-600">
                            <span>{{ __('Verify Code') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="show_signature" value="1" x-model="form.show_signature" @change="schedulePreview()" class="rounded border-slate-300 text-cyan-600">
                            <span>{{ __('Signature Line') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="show_watermark" value="1" x-model="form.show_watermark" @change="schedulePreview()" class="rounded border-slate-300 text-cyan-600">
                            <span>{{ __('VOID Watermark') }}</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-[10.5px] font-semibold text-slate-600 mb-1">{{ __('Footer Note') }}</label>
                        <input type="text" name="footer_note" x-model="form.footer_note" @input="schedulePreview()"
                               class="w-full h-[34px] px-2.5 rounded-sm border border-slate-200 bg-slate-50 text-xs">
                    </div>
                </div>
            </div>

            <!-- Custom HTML & CSS Mode -->
            <div x-show="form.design_mode === 'custom_html'" x-cloak class="border-t border-slate-100 pt-3 space-y-2.5">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">{{ __('Click Token to Insert into HTML') }}</div>
                    <div class="flex flex-wrap gap-1 max-h-28 overflow-y-auto p-1.5 rounded-sm bg-slate-50 border border-slate-200">
                        @foreach($tokens as $token => $label)
                            <button type="button"
                                    @click="insertToken('{{ $token }}')"
                                    title="{{ $label }}"
                                    class="px-1.5 py-0.5 rounded bg-white hover:bg-cyan-50 border border-slate-200 hover:border-cyan-300 text-[10px] font-mono text-slate-700 cursor-pointer transition">
                                {{ $token }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-[10.5px] font-semibold text-slate-600 mb-1">{{ __('Custom HTML Body') }}</label>
                    <textarea x-ref="htmlEditor" name="custom_html" x-model="form.custom_html" @input="schedulePreview()" rows="10"
                              class="w-full p-2 rounded-sm border border-slate-200 bg-slate-50 font-mono text-[11px] text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden"></textarea>
                </div>

                <div>
                    <label class="block text-[10.5px] font-semibold text-slate-600 mb-1">{{ __('Custom CSS (Optional)') }}</label>
                    <textarea name="custom_css" x-model="form.custom_css" @input="schedulePreview()" rows="5"
                              placeholder=".pt-sheet { border-top: 4px solid #0891b2; }"
                              class="w-full p-2 rounded-sm border border-slate-200 bg-slate-50 font-mono text-[11px] text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden"></textarea>
                </div>
            </div>

            <!-- Activation Toggles -->
            <div class="border-t border-slate-100 pt-3 flex flex-wrap gap-4 text-xs">
                <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium">
                    <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-emerald-600">
                    <span>{{ __('Active') }}</span>
                </label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium">
                    <input type="checkbox" name="is_default" value="1" x-model="form.is_default" class="rounded border-slate-300 text-amber-600">
                    <span>{{ __('Set as Default for Document Type') }}</span>
                </label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium">
                    <input type="checkbox" name="is_available_to_tenants" value="1" x-model="form.is_available_to_tenants" class="rounded border-slate-300 text-cyan-600">
                    <span>{{ __('Available to Tenants') }}</span>
                </label>
            </div>
        </form>

        <!-- Right: Live Preview -->
        <div class="lg:col-span-7 bg-white rounded-md border border-slate-200 overflow-hidden shadow-2xs">
            <div class="px-3 py-2 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2 text-xs font-bold text-slate-700">
                    <i class="fas fa-desktop text-cyan-600"></i>
                    <span>{{ __('Real-Time Print Preview') }}</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="form.paper_size = 'a4'; refreshPreview()"
                            :class="form.paper_size === 'a4' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                            class="px-2 py-0.5 rounded text-[10.5px] font-semibold border cursor-pointer transition">A4</button>
                    <button type="button" @click="form.paper_size = 'thermal_80'; refreshPreview()"
                            :class="form.paper_size === 'thermal_80' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                            class="px-2 py-0.5 rounded text-[10.5px] font-semibold border cursor-pointer transition">80mm POS</button>
                    <button type="button" @click="form.paper_size = 'thermal_58'; refreshPreview()"
                            :class="form.paper_size === 'thermal_58' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                            class="px-2 py-0.5 rounded text-[10.5px] font-semibold border cursor-pointer transition">58mm POS</button>
                </div>
            </div>
            <div class="bg-slate-100 p-2">
                <iframe x-ref="previewFrame"
                        class="w-full h-[760px] bg-white rounded border border-slate-200"
                        title="Print Template Live Preview"></iframe>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function printTemplateStudio() {
    return {
        previewLoading: false,
        debounceTimer: null,
        form: {
            name: @json(old('name', $template->name ?? '')),
            document_type: @json(old('document_type', $template->document_type ?? 'customer_invoice')),
            design_mode: @json(old('design_mode', $template->design_mode ?? 'visual')),
            accent_color: @json(old('accent_color', $themeConfig['accent_color'] ?? '#0891b2')),
            header_style: @json(old('header_style', $themeConfig['header_style'] ?? 'compact_split')),
            paper_size: @json(old('paper_size', $themeConfig['paper_size'] ?? 'a4')),
            font_size: @json(old('font_size', $themeConfig['font_size'] ?? '12.5')),
            show_logo: @json((bool) old('show_logo', $themeConfig['show_logo'] ?? true)),
            show_address: @json((bool) old('show_address', $themeConfig['show_address'] ?? true)),
            show_verify_code: @json((bool) old('show_verify_code', $themeConfig['show_verify_code'] ?? true)),
            show_signature: @json((bool) old('show_signature', $themeConfig['show_signature'] ?? true)),
            show_watermark: @json((bool) old('show_watermark', $themeConfig['show_watermark'] ?? true)),
            footer_note: @json(old('footer_note', $themeConfig['footer_note'] ?? 'Thank you for choosing our service!')),
            custom_html: @json(old('custom_html', $template->custom_html ?? '')),
            custom_css: @json(old('custom_css', $template->custom_css ?? '')),
            is_active: @json((bool) old('is_active', $template->is_active ?? true)),
            is_default: @json((bool) old('is_default', $template->is_default ?? false)),
            is_available_to_tenants: @json((bool) old('is_available_to_tenants', $template->is_available_to_tenants ?? true)),
        },
        init() {
            this.refreshPreview();
        },
        schedulePreview() {
            clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(() => this.refreshPreview(), 320);
        },
        insertToken(token) {
            const el = this.$refs.htmlEditor;
            if (!el) return;
            const start = el.selectionStart || 0;
            const end = el.selectionEnd || 0;
            this.form.custom_html = this.form.custom_html.slice(0, start) + token + this.form.custom_html.slice(end);
            this.$nextTick(() => {
                el.focus();
                el.selectionStart = el.selectionEnd = start + token.length;
                this.schedulePreview();
            });
        },
        async refreshPreview() {
            this.previewLoading = true;
            try {
                const res = await fetch('{{ route('owner.settings.print-templates.preview') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(this.form)
                });
                const data = await res.json();
                if (res.ok && data.success && this.$refs.previewFrame) {
                    this.$refs.previewFrame.srcdoc = data.html;
                }
            } catch (e) {
                console.error(e);
            } finally {
                this.previewLoading = false;
            }
        }
    };
}
</script>
@endpush
