@extends('owner.layouts.app')

@section('page-title', $isEdit ? ('Edit Template: ' . $template->name) : 'Create Print Template')

@section('content')
<div class="space-y-3"
     x-data="printTemplateStudio()"
     x-init="init()">

    <!-- Top Action Bar -->
    <div class="bg-white rounded-md border border-slate-200 p-[5px] sm:p-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 shadow-2xs">
        <div class="flex items-center gap-2 min-w-0">
            <a href="{{ route('owner.settings.print-templates') }}"
               class="h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200 inline-flex items-center gap-1.5 transition flex-shrink-0">
                <i class="fas fa-arrow-left text-[11px]"></i>
                <span>{{ __('Back') }}</span>
            </a>
            <span class="text-xs sm:text-sm font-bold text-slate-800 truncate">{{ $isEdit ? $template->name : __('New Print Template') }}</span>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-1.5 sm:gap-2 flex-shrink-0">
            <button type="button"
                    @click="refreshPreview()"
                    class="h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200 inline-flex items-center justify-center gap-1.5 cursor-pointer transition whitespace-nowrap">
                <i class="fas fa-rotate text-[11px]" :class="previewLoading ? 'fa-spin text-cyan-600' : 'text-slate-500'"></i>
                <span>{{ __('Refresh Preview') }}</span>
            </button>
            @if($isEdit)
                <a href="{{ route('owner.settings.print-templates.preview-saved', $template) }}"
                   target="_blank"
                   rel="noopener"
                   class="h-[34px] px-3 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200 inline-flex items-center justify-center gap-1.5 transition whitespace-nowrap">
                    <i class="fas fa-up-right-from-square text-[11px] text-slate-500"></i>
                    <span>{{ __('Open Tab') }}</span>
                </a>
            @endif
            <button type="submit"
                    form="printTemplateForm"
                    class="col-span-2 sm:col-span-1 h-[34px] px-4 rounded-md bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-semibold shadow-xs inline-flex items-center justify-center gap-1.5 cursor-pointer transition whitespace-nowrap">
                <i class="fas fa-save text-[11px]"></i>
                <span>{{ $isEdit ? __('Save Changes') : __('Create Template') }}</span>
            </button>
        </div>
    </div>

    <!-- Split-Screen Studio -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">

        <!-- Left: Per-Field Drag & Drop Builder -->
        <form id="printTemplateForm"
              method="POST"
              action="{{ $isEdit ? route('owner.settings.print-templates.update', $template) : route('owner.settings.print-templates.store') }}"
              class="lg:col-span-6 bg-white rounded-md border border-slate-200 p-3 space-y-3 shadow-2xs">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif
            <input type="hidden" name="blocks_json" :value="JSON.stringify(form.blocks)">

            @if($errors->any())
                <div class="p-2.5 rounded-md bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <div>
                    <label class="block text-[10.5px] font-bold text-slate-700 mb-1">{{ __('Template Name') }} *</label>
                    <input type="text" name="name" x-model="form.name" required
                           placeholder="e.g. Corporate Blue Invoice"
                           class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 text-xs text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                </div>

                <div>
                    <label class="block text-[10.5px] font-bold text-slate-700 mb-1">{{ __('Document Type') }} *</label>
                    <select name="document_type" x-model="form.document_type" @change="schedulePreview()"
                            class="w-full h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 text-xs text-slate-800">
                        @foreach($documentTypes as $key => $label)
                            <option value="{{ $key }}">{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10.5px] font-bold text-slate-700 mb-1">{{ __('Design Mode') }} *</label>
                    <select name="design_mode" x-model="form.design_mode" @change="schedulePreview()"
                            class="w-full h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 text-xs text-slate-800">
                        @foreach($designModes as $key => $label)
                            <option value="{{ $key }}">{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Theme & Paper Settings -->
            <div class="border-t border-slate-100 pt-2.5 space-y-2">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-600 mb-1">{{ __('Accent Color') }}</label>
                        <input type="color" name="accent_color" x-model="form.accent_color" @input="schedulePreview()"
                               class="w-full h-[34px] p-0.5 rounded-md border border-slate-200 bg-white cursor-pointer">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-600 mb-1">{{ __('Header Style') }}</label>
                        <select name="header_style" x-model="form.header_style" @change="schedulePreview()"
                                class="w-full h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 text-xs">
                            <option value="compact_split">Compact Split</option>
                            <option value="centered">Centered</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-600 mb-1">{{ __('Paper Size') }}</label>
                        <select name="paper_size" x-model="form.paper_size" @change="schedulePreview()"
                                class="w-full h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 text-xs">
                            <option value="a4">A4 Standard</option>
                            <option value="letter">Letter</option>
                            <option value="thermal_80">80mm Thermal</option>
                            <option value="thermal_58">58mm Thermal</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-600 mb-1">{{ __('Font Size (px)') }}</label>
                        <input type="number" step="0.5" min="10" max="16" name="font_size" x-model="form.font_size" @input="schedulePreview()"
                               class="w-full h-[34px] px-2 rounded-md border border-slate-200 bg-slate-50 text-xs font-mono">
                    </div>
                </div>

                <!-- Visual Per-Field Drag & Drop Builder -->
                <div x-show="form.design_mode === 'visual'" class="space-y-2.5 pt-1">
                    <div class="flex flex-wrap gap-3 text-[11px]">
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="checkbox" name="show_logo" value="1" x-model="form.show_logo" @change="schedulePreview()" class="rounded border-slate-300 text-cyan-600">
                            <span>{{ __('Logo') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="checkbox" name="show_address" value="1" x-model="form.show_address" @change="schedulePreview()" class="rounded border-slate-300 text-cyan-600">
                            <span>{{ __('Address') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="checkbox" name="show_verify_code" value="1" x-model="form.show_verify_code" @change="schedulePreview()" class="rounded border-slate-300 text-cyan-600">
                            <span>{{ __('Verify Code') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="checkbox" name="show_signature" value="1" x-model="form.show_signature" @change="schedulePreview()" class="rounded border-slate-300 text-cyan-600">
                            <span>{{ __('Signature') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="checkbox" name="show_watermark" value="1" x-model="form.show_watermark" @change="schedulePreview()" class="rounded border-slate-300 text-cyan-600">
                            <span>{{ __('VOID Stamp') }}</span>
                        </label>
                    </div>

                    <!-- Categorized Draggable Element Palette -->
                    <div class="p-2 rounded-md bg-slate-50 border border-slate-200 space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                            <div class="flex flex-wrap gap-1">
                                <template x-for="tab in ['Company', 'Document', 'Customer', 'Billing', 'Totals', 'Extras']" :key="tab">
                                    <button type="button"
                                            @click="paletteTab = tab"
                                            :class="paletteTab === tab ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                                            class="px-2 py-0.5 rounded text-[10px] font-bold border cursor-pointer transition"
                                            x-text="tab"></button>
                                </template>
                            </div>
                            <button type="button" @click="resetDefaultBlocks()"
                                    class="text-[10.5px] font-semibold text-cyan-700 hover:underline cursor-pointer">
                                {{ __('Reset Default') }}
                            </button>
                        </div>

                        <div class="flex flex-wrap gap-1">
                            @foreach($blockCatalog as $typeKey => $meta)
                                @if(!str_contains($meta['label'], '(Grouped)'))
                                    <button type="button"
                                            x-show="paletteTab === '{{ $meta['group'] }}'"
                                            draggable="true"
                                            @dragstart="startCatalogDrag('{{ $typeKey }}')"
                                            @click="addBlock('{{ $typeKey }}')"
                                            class="px-2 py-1 rounded-md bg-white hover:bg-cyan-50 border border-slate-200 hover:border-cyan-300 text-[10.5px] font-semibold text-slate-700 inline-flex items-center gap-1 cursor-grab active:cursor-grabbing transition shadow-2xs">
                                        <i class="fas {{ $meta['icon'] }} text-cyan-600 text-[10px]"></i>
                                        <span>{{ __($meta['label']) }}</span>
                                        <i class="fas fa-plus text-[9px] text-slate-400"></i>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <!-- 12-Column Drag & Drop Per-Field Canvas -->
                    <div class="p-2 rounded-md bg-slate-100/80 border border-dashed border-slate-300 space-y-1.5 max-h-[470px] overflow-y-auto"
                         @dragover.prevent
                         @drop.prevent="dropAtEnd()">
                        <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-slate-500 px-0.5">
                            <span>{{ __('Drag & Drop Fields (Position, Width %, Alignment)') }}</span>
                            <span class="font-mono" x-text="form.blocks.length + ' fields'"></span>
                        </div>

                        <div class="grid grid-cols-12 gap-1.5">
                            <template x-for="(block, idx) in form.blocks" :key="block.id">
                                <div draggable="true"
                                     @dragstart="startCanvasDrag(idx)"
                                     @dragover.prevent="dragOverIndex = idx"
                                     @dragleave="if (dragOverIndex === idx) dragOverIndex = null"
                                     @drop.prevent.stop="dropOnBlock(idx)"
                                     @dragend="resetDragState()"
                                     :class="[
                                         spanClass(block.width),
                                         dragOverIndex === idx ? 'ring-2 ring-cyan-500 bg-cyan-50/50' : 'bg-white',
                                         !block.visible ? 'opacity-50' : ''
                                     ]"
                                     class="rounded-md border border-slate-200 p-1.5 space-y-1 shadow-2xs transition cursor-grab active:cursor-grabbing">

                                    <div class="flex items-center justify-between gap-1">
                                        <div class="flex items-center gap-1 min-w-0">
                                            <i class="fas fa-grip-vertical text-slate-400 text-[9px] flex-shrink-0"></i>
                                            <span class="text-[10.5px] font-bold text-slate-800 truncate" x-text="block.label || block.type"></span>
                                        </div>

                                        <div class="flex items-center gap-0.5 flex-shrink-0">
                                            <button type="button" @click="moveBlock(idx, -1)" :disabled="idx === 0"
                                                    class="w-4 h-4 rounded hover:bg-slate-100 text-slate-500 disabled:opacity-30 text-[9px] cursor-pointer" title="Up">
                                                <i class="fas fa-arrow-up"></i>
                                            </button>
                                            <button type="button" @click="moveBlock(idx, 1)" :disabled="idx === form.blocks.length - 1"
                                                    class="w-4 h-4 rounded hover:bg-slate-100 text-slate-500 disabled:opacity-30 text-[9px] cursor-pointer" title="Down">
                                                <i class="fas fa-arrow-down"></i>
                                            </button>
                                            <button type="button" @click="block.visible = !block.visible; schedulePreview()"
                                                    class="w-4 h-4 rounded hover:bg-slate-100 text-[9px] cursor-pointer"
                                                    :class="block.visible ? 'text-emerald-600' : 'text-slate-400'" title="Show/Hide">
                                                <i class="fas" :class="block.visible ? 'fa-eye' : 'fa-eye-slash'"></i>
                                            </button>
                                            <button type="button" @click="removeBlock(idx)"
                                                    class="w-4 h-4 rounded hover:bg-rose-50 text-rose-500 text-[9px] cursor-pointer" title="Remove">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Width + Alignment + Style Row -->
                                    <div class="flex flex-wrap items-center justify-between gap-1 pt-1 border-t border-slate-100">
                                        <div class="inline-flex rounded border border-slate-200 overflow-hidden text-[9px] font-bold">
                                            <template x-for="w in ['100', '50', '33', '25']" :key="w">
                                                <button type="button" @click="block.width = w; schedulePreview()"
                                                        :class="String(block.width) === w ? 'bg-slate-800 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
                                                        class="px-1 py-0.5 cursor-pointer" x-text="w + '%'"></button>
                                            </template>
                                        </div>

                                        <div class="inline-flex rounded border border-slate-200 overflow-hidden text-[9px] font-bold">
                                            <button type="button" @click="block.align = 'left'; schedulePreview()"
                                                    :class="block.align === 'left' ? 'bg-cyan-600 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
                                                    class="px-1 py-0.5 cursor-pointer" title="Left"><i class="fas fa-align-left"></i></button>
                                            <button type="button" @click="block.align = 'center'; schedulePreview()"
                                                    :class="block.align === 'center' ? 'bg-cyan-600 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
                                                    class="px-1 py-0.5 cursor-pointer" title="Center"><i class="fas fa-align-center"></i></button>
                                            <button type="button" @click="block.align = 'right'; schedulePreview()"
                                                    :class="block.align === 'right' ? 'bg-cyan-600 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
                                                    class="px-1 py-0.5 cursor-pointer" title="Right"><i class="fas fa-align-right"></i></button>
                                        </div>

                                        <div class="inline-flex rounded border border-slate-200 overflow-hidden text-[9px] font-bold">
                                            <button type="button" @click="block.show_label = !block.show_label; schedulePreview()"
                                                    :class="block.show_label ? 'bg-indigo-600 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
                                                    class="px-1 py-0.5 cursor-pointer" title="Show/Hide Field Label">Lbl</button>
                                            <button type="button" @click="block.bold = !block.bold; schedulePreview()"
                                                    :class="block.bold ? 'bg-indigo-600 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
                                                    class="px-1 py-0.5 cursor-pointer" title="Bold">B</button>
                                            <button type="button" @click="block.boxed = !block.boxed; schedulePreview()"
                                                    :class="block.boxed ? 'bg-indigo-600 text-white' : 'bg-slate-50 text-slate-600 hover:bg-slate-100'"
                                                    class="px-1 py-0.5 cursor-pointer" title="Box Border">Box</button>
                                        </div>
                                    </div>

                                    <!-- Editable Custom Label or Custom Text -->
                                    <template x-if="block.show_label && block.type !== 'custom_text' && block.type !== 'divider'">
                                        <input type="text" x-model="block.label" @input="schedulePreview()"
                                               placeholder="{{ __('Field label...') }}"
                                               class="w-full h-[24px] px-1.5 rounded border border-slate-200 bg-slate-50 text-[10px] focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                    </template>
                                    <template x-if="block.type === 'custom_text'">
                                        <input type="text" x-model="block.text" @input="schedulePreview()"
                                               placeholder="{{ __('Enter custom notice or text...') }}"
                                               class="w-full h-[26px] px-1.5 rounded border border-slate-200 bg-slate-50 text-[10.5px] focus:bg-white focus:border-cyan-500 focus:outline-hidden">
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-semibold text-slate-600 mb-1">{{ __('Footer Note') }}</label>
                        <input type="text" name="footer_note" x-model="form.footer_note" @input="schedulePreview()"
                               class="w-full h-[34px] px-2.5 rounded-md border border-slate-200 bg-slate-50 text-xs">
                    </div>
                </div>
            </div>

            <!-- Custom HTML & CSS Mode -->
            <div x-show="form.design_mode === 'custom_html'" x-cloak class="border-t border-slate-100 pt-2.5 space-y-2">
                <div>
                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('Click Token to Insert into HTML') }}</div>
                    <div class="flex flex-wrap gap-1 max-h-24 overflow-y-auto p-1.5 rounded-md bg-slate-50 border border-slate-200">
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
                              class="w-full p-2 rounded-md border border-slate-200 bg-slate-50 font-mono text-[11px] text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden"></textarea>
                </div>

                <div>
                    <label class="block text-[10.5px] font-semibold text-slate-600 mb-1">{{ __('Custom CSS (Optional)') }}</label>
                    <textarea name="custom_css" x-model="form.custom_css" @input="schedulePreview()" rows="4"
                              placeholder=".pt-sheet { border-top: 4px solid #0891b2; }"
                              class="w-full p-2 rounded-md border border-slate-200 bg-slate-50 font-mono text-[11px] text-slate-800 focus:bg-white focus:border-cyan-500 focus:outline-hidden"></textarea>
                </div>
            </div>

            <!-- Activation Toggles -->
            <div class="border-t border-slate-100 pt-2.5 flex flex-wrap gap-4 text-xs">
                <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium">
                    <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-emerald-600">
                    <span>{{ __('Active') }}</span>
                </label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium">
                    <input type="checkbox" name="is_default" value="1" x-model="form.is_default" class="rounded border-slate-300 text-amber-600">
                    <span>{{ __('Set as Default') }}</span>
                </label>
                <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium">
                    <input type="checkbox" name="is_available_to_tenants" value="1" x-model="form.is_available_to_tenants" class="rounded border-slate-300 text-cyan-600">
                    <span>{{ __('Available to Tenants') }}</span>
                </label>
            </div>
        </form>

        <!-- Right: Live Preview -->
        <div class="lg:col-span-6 bg-white rounded-md border border-slate-200 overflow-hidden shadow-2xs lg:sticky lg:top-4">
            <div class="px-3 py-2 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 text-xs font-bold text-slate-700">
                    <i class="fas fa-desktop text-cyan-600"></i>
                    <span>{{ __('Real-Time Print Preview') }}</span>
                </div>
                <div class="flex items-center gap-1">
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
    const catalog = @json($blockCatalog);
    const defaultBlocks = @json(app(\App\Services\Print\PrintTemplateService::class)->defaultBlocks());

    return {
        paletteTab: 'Customer',
        previewLoading: false,
        debounceTimer: null,
        dragSourceIndex: null,
        dragCatalogType: null,
        dragOverIndex: null,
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
            blocks: @json($initialBlocks),
        },
        init() {
            this.refreshPreview();
        },
        spanClass(width) {
            const w = String(width || '100');
            if (w === '25') return 'col-span-12 sm:col-span-3';
            if (w === '33') return 'col-span-12 sm:col-span-4';
            if (w === '50' || w === 'half') return 'col-span-12 sm:col-span-6';
            return 'col-span-12';
        },
        makeBlock(type) {
            const meta = catalog[type] || { label: type, default_width: '50', default_align: 'left', show_label: true };
            return {
                id: 'f_' + Date.now() + '_' + Math.floor(Math.random() * 1000),
                type: type,
                label: meta.label,
                width: String(meta.default_width || '50'),
                align: meta.default_align || 'left',
                visible: true,
                show_label: !!meta.show_label,
                bold: !!meta.bold,
                boxed: !!meta.boxed,
                text: type === 'custom_text' ? 'Thank you for choosing our service!' : ''
            };
        },
        addBlock(type) {
            this.form.blocks.push(this.makeBlock(type));
            this.schedulePreview();
        },
        removeBlock(idx) {
            this.form.blocks.splice(idx, 1);
            this.schedulePreview();
        },
        moveBlock(idx, dir) {
            const target = idx + dir;
            if (target < 0 || target >= this.form.blocks.length) return;
            const item = this.form.blocks.splice(idx, 1)[0];
            this.form.blocks.splice(target, 0, item);
            this.schedulePreview();
        },
        resetDefaultBlocks() {
            this.form.blocks = JSON.parse(JSON.stringify(defaultBlocks));
            this.schedulePreview();
        },
        startCatalogDrag(type) {
            this.dragCatalogType = type;
            this.dragSourceIndex = null;
        },
        startCanvasDrag(idx) {
            this.dragSourceIndex = idx;
            this.dragCatalogType = null;
        },
        dropOnBlock(targetIdx) {
            if (this.dragCatalogType) {
                this.form.blocks.splice(targetIdx, 0, this.makeBlock(this.dragCatalogType));
                this.schedulePreview();
            } else if (this.dragSourceIndex !== null && this.dragSourceIndex !== targetIdx) {
                const moved = this.form.blocks.splice(this.dragSourceIndex, 1)[0];
                this.form.blocks.splice(targetIdx, 0, moved);
                this.schedulePreview();
            }
            this.resetDragState();
        },
        dropAtEnd() {
            if (this.dragCatalogType) {
                this.form.blocks.push(this.makeBlock(this.dragCatalogType));
                this.schedulePreview();
            }
            this.resetDragState();
        },
        resetDragState() {
            this.dragSourceIndex = null;
            this.dragCatalogType = null;
            this.dragOverIndex = null;
        },
        schedulePreview() {
            clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(() => this.refreshPreview(), 250);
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
