<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\PrintTemplate;
use App\Models\Tenant;
use App\Services\Print\PrintTemplateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OwnerPrintTemplateController extends Controller
{
    public function __construct(private readonly PrintTemplateService $templateService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $documentType = trim((string) $request->input('document_type', ''));
        $designMode = trim((string) $request->input('design_mode', ''));
        $status = trim((string) $request->input('status', ''));
        $perPage = in_array((int) $request->input('per_page', 15), [15, 20, 30, 50, 100], true)
            ? (int) $request->input('per_page', 15)
            : 15;

        $query = PrintTemplate::query()->latest('is_default')->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%")
                  ->orWhere('document_type', 'like', "%{$search}%");
            });
        }

        if ($documentType !== '' && array_key_exists($documentType, PrintTemplate::DOCUMENT_TYPES)) {
            $query->where('document_type', $documentType);
        }

        if ($designMode !== '' && array_key_exists($designMode, PrintTemplate::DESIGN_MODES)) {
            $query->where('design_mode', $designMode);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $templates = $query->paginate($perPage)->withQueryString();

        $totalCount = PrintTemplate::count();
        $activeCount = PrintTemplate::where('is_active', true)->count();
        $defaultCount = PrintTemplate::where('is_default', true)->count();
        $visualCount = PrintTemplate::where('design_mode', 'visual')->count();
        $customCount = PrintTemplate::where('design_mode', 'custom_html')->count();

        return view('owner.print_templates.index', [
            'templates' => $templates,
            'documentTypes' => PrintTemplate::DOCUMENT_TYPES,
            'designModes' => PrintTemplate::DESIGN_MODES,
            'totalCount' => $totalCount,
            'activeCount' => $activeCount,
            'defaultCount' => $defaultCount,
            'visualCount' => $visualCount,
            'customCount' => $customCount,
            'documentType' => $documentType,
            'designMode' => $designMode,
            'status' => $status,
            'perPage' => $perPage,
        ]);
    }

    public function create(Request $request): View
    {
        $docType = (string) $request->input('document_type', 'customer_invoice');
        if (! array_key_exists($docType, PrintTemplate::DOCUMENT_TYPES)) {
            $docType = 'customer_invoice';
        }

        $template = new PrintTemplate([
            'document_type' => $docType,
            'design_mode' => 'visual',
            'theme_config' => PrintTemplate::DEFAULT_THEME_CONFIG,
            'custom_html' => $this->templateService->defaultCustomHtml($docType),
            'custom_css' => '',
            'is_active' => true,
            'is_default' => false,
            'is_available_to_tenants' => true,
        ]);

        return $this->studioView($template, false);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $slug = $this->uniqueSlug($validated['name']);

        DB::transaction(function () use ($validated, $slug) {
            if (! empty($validated['is_default'])) {
                PrintTemplate::where('document_type', $validated['document_type'])
                    ->update(['is_default' => false]);
            }

            PrintTemplate::create([
                'name' => $validated['name'],
                'slug' => $slug,
                'document_type' => $validated['document_type'],
                'design_mode' => $validated['design_mode'],
                'theme_config' => $validated['theme_config'],
                'custom_html' => $validated['custom_html'],
                'custom_css' => $validated['custom_css'],
                'is_active' => $validated['is_active'],
                'is_default' => $validated['is_default'],
                'is_available_to_tenants' => $validated['is_available_to_tenants'],
                'created_by' => Auth::id(),
            ]);
        });

        return redirect()
            ->route('owner.settings.print-templates')
            ->with('success', __('Print template created successfully.'));
    }

    public function edit(PrintTemplate $printTemplate): View
    {
        if (trim((string) $printTemplate->custom_html) === '') {
            $printTemplate->custom_html = $this->templateService->defaultCustomHtml((string) $printTemplate->document_type);
        }

        return $this->studioView($printTemplate, true);
    }

    public function update(Request $request, PrintTemplate $printTemplate): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        DB::transaction(function () use ($validated, $printTemplate) {
            if (! empty($validated['is_default'])) {
                PrintTemplate::where('document_type', $validated['document_type'])
                    ->where('id', '!=', $printTemplate->id)
                    ->update(['is_default' => false]);
            }

            $printTemplate->update([
                'name' => $validated['name'],
                'document_type' => $validated['document_type'],
                'design_mode' => $validated['design_mode'],
                'theme_config' => $validated['theme_config'],
                'custom_html' => $validated['custom_html'],
                'custom_css' => $validated['custom_css'],
                'is_active' => $validated['is_active'],
                'is_default' => $validated['is_default'],
                'is_available_to_tenants' => $validated['is_available_to_tenants'],
            ]);
        });

        return redirect()
            ->route('owner.settings.print-templates.edit', $printTemplate)
            ->with('success', __('Print template updated successfully.'));
    }

    public function preview(Request $request): JsonResponse
    {
        $docType = (string) $request->input('document_type', 'customer_invoice');
        if (! array_key_exists($docType, PrintTemplate::DOCUMENT_TYPES)) {
            $docType = 'customer_invoice';
        }

        $designMode = (string) $request->input('design_mode', 'visual');
        if (! array_key_exists($designMode, PrintTemplate::DESIGN_MODES)) {
            $designMode = 'visual';
        }

        $temp = new PrintTemplate([
            'name' => (string) $request->input('name', 'Preview Template'),
            'document_type' => $docType,
            'design_mode' => $designMode,
            'theme_config' => $this->extractThemeConfig($request),
            'custom_html' => (string) $request->input('custom_html', ''),
            'custom_css' => (string) $request->input('custom_css', ''),
        ]);

        $tenant = Tenant::query()->first();
        $tokens = $this->templateService->sampleTokens($docType, $tenant);
        $html = $this->templateService->renderTemplate($temp, $tokens, false);

        return response()->json([
            'success' => true,
            'html' => $html,
        ]);
    }

    public function previewSaved(PrintTemplate $printTemplate): Response
    {
        $tenant = Tenant::query()->first();
        $tokens = $this->templateService->sampleTokens((string) $printTemplate->document_type, $tenant);
        $html = $this->templateService->renderTemplate($printTemplate, $tokens, true);

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public function toggleStatus(PrintTemplate $printTemplate): JsonResponse|RedirectResponse
    {
        $printTemplate->update([
            'is_active' => ! $printTemplate->is_active,
            'is_default' => ! $printTemplate->is_active ? $printTemplate->is_default : false,
        ]);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'is_active' => $printTemplate->is_active,
                'message' => $printTemplate->is_active ? __('Template enabled.') : __('Template disabled.'),
            ]);
        }

        return back()->with('success', __('Template status updated.'));
    }

    public function setDefault(PrintTemplate $printTemplate): RedirectResponse
    {
        DB::transaction(function () use ($printTemplate) {
            PrintTemplate::where('document_type', $printTemplate->document_type)
                ->update(['is_default' => false]);

            $printTemplate->update([
                'is_active' => true,
                'is_default' => true,
            ]);
        });

        return back()->with('success', __(':name set as default template for :type.', [
            'name' => $printTemplate->name,
            'type' => $printTemplate->document_type_label,
        ]));
    }

    public function duplicate(PrintTemplate $printTemplate): RedirectResponse
    {
        $copyName = $printTemplate->name . ' (Copy)';
        PrintTemplate::create([
            'name' => $copyName,
            'slug' => $this->uniqueSlug($copyName),
            'document_type' => $printTemplate->document_type,
            'design_mode' => $printTemplate->design_mode,
            'theme_config' => $printTemplate->theme_config,
            'custom_html' => $printTemplate->custom_html,
            'custom_css' => $printTemplate->custom_css,
            'is_active' => true,
            'is_default' => false,
            'is_available_to_tenants' => $printTemplate->is_available_to_tenants,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', __('Template duplicated successfully.'));
    }

    public function seedDefaults(): RedirectResponse
    {
        $count = $this->templateService->seedDefaults(Auth::id());

        return back()->with('success', $count > 0
            ? __(':count starter print templates seeded.', ['count' => $count])
            : __('Starter print templates are already present.'));
    }

    public function destroy(PrintTemplate $printTemplate): RedirectResponse
    {
        $printTemplate->delete();

        return redirect()
            ->route('owner.settings.print-templates')
            ->with('success', __('Print template deleted.'));
    }

    private function studioView(PrintTemplate $template, bool $isEdit): View
    {
        $themeConfig = $template->resolvedThemeConfig();
        $initialBlocks = is_array($themeConfig['blocks'] ?? null) && count($themeConfig['blocks']) > 0
            ? $themeConfig['blocks']
            : $this->templateService->defaultBlocks();

        return view('owner.print_templates.studio', [
            'template' => $template,
            'isEdit' => $isEdit,
            'documentTypes' => PrintTemplate::DOCUMENT_TYPES,
            'designModes' => PrintTemplate::DESIGN_MODES,
            'themeConfig' => $themeConfig,
            'blockCatalog' => $this->templateService->blockCatalog(),
            'initialBlocks' => $initialBlocks,
            'tokens' => $this->templateService->availableTokens(),
        ]);
    }

    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'document_type' => ['required', Rule::in(array_keys(PrintTemplate::DOCUMENT_TYPES))],
            'design_mode' => ['required', Rule::in(array_keys(PrintTemplate::DESIGN_MODES))],
            'custom_html' => ['nullable', 'string', 'max:150000'],
            'custom_css' => ['nullable', 'string', 'max:50000'],
            'is_active' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
            'is_available_to_tenants' => ['nullable', 'boolean'],
        ]);

        return [
            'name' => $validated['name'],
            'document_type' => $validated['document_type'],
            'design_mode' => $validated['design_mode'],
            'theme_config' => $this->extractThemeConfig($request),
            'custom_html' => $validated['custom_html'] ?? '',
            'custom_css' => $validated['custom_css'] ?? '',
            'is_active' => $request->boolean('is_active', true),
            'is_default' => $request->boolean('is_default', false),
            'is_available_to_tenants' => $request->boolean('is_available_to_tenants', true),
        ];
    }

    private function extractThemeConfig(Request $request): array
    {
        $accent = (string) $request->input('accent_color', '#0891b2');
        if (! preg_match('/^#[0-9a-fA-F]{3,8}$/', $accent)) {
            $accent = '#0891b2';
        }

        $headerStyle = in_array($request->input('header_style'), ['compact_split', 'centered'], true)
            ? (string) $request->input('header_style')
            : 'compact_split';

        $paperSize = in_array($request->input('paper_size'), ['a4', 'letter', 'thermal_80', 'thermal_58'], true)
            ? (string) $request->input('paper_size')
            : 'a4';

        $fontSize = (float) $request->input('font_size', 12.5);
        $fontSize = (string) max(10, min(16, $fontSize));

        $rawBlocks = $request->input('blocks');
        if (! is_array($rawBlocks)) {
            $decoded = json_decode((string) $request->input('blocks_json', ''), true);
            $rawBlocks = is_array($decoded) ? $decoded : null;
        }

        $catalog = $this->templateService->blockCatalog();
        $blocks = [];
        if (is_array($rawBlocks)) {
            foreach ($rawBlocks as $idx => $item) {
                if (! is_array($item)) {
                    continue;
                }
                $type = (string) ($item['type'] ?? '');
                if (! array_key_exists($type, $catalog)) {
                    continue;
                }
                $width = (string) ($item['width'] ?? '100');
                if ($width === 'full') {
                    $width = '100';
                } elseif ($width === 'half') {
                    $width = '50';
                } elseif (! in_array($width, ['100', '50', '33', '25'], true)) {
                    $width = '100';
                }

                $blocks[] = [
                    'id' => Str::limit(preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($item['id'] ?? ('blk_' . $idx))) ?: ('blk_' . $idx), 40, ''),
                    'type' => $type,
                    'label' => Str::limit(trim((string) ($item['label'] ?? $catalog[$type]['label'])), 60, ''),
                    'width' => $width,
                    'align' => in_array($item['align'] ?? 'left', ['left', 'center', 'right'], true) ? $item['align'] : 'left',
                    'visible' => ! array_key_exists('visible', $item) || (bool) $item['visible'],
                    'show_label' => (bool) ($item['show_label'] ?? false),
                    'bold' => (bool) ($item['bold'] ?? false),
                    'boxed' => (bool) ($item['boxed'] ?? false),
                    'text' => Str::limit(trim((string) ($item['text'] ?? '')), 300, ''),
                ];
            }
        }

        if (empty($blocks)) {
            $blocks = $this->templateService->defaultBlocks();
        }

        return [
            'accent_color' => $accent,
            'header_style' => $headerStyle,
            'paper_size' => $paperSize,
            'font_size' => $fontSize,
            'show_logo' => $request->boolean('show_logo'),
            'show_address' => $request->boolean('show_address'),
            'show_verify_code' => $request->boolean('show_verify_code'),
            'show_signature' => $request->boolean('show_signature'),
            'show_watermark' => $request->boolean('show_watermark'),
            'footer_note' => Str::limit(trim((string) $request->input('footer_note', 'Thank you for choosing our service!')), 240, ''),
            'blocks' => $blocks,
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'print-template';
        $slug = $base;
        $i = 1;
        while (PrintTemplate::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
