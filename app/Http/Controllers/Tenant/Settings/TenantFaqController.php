<?php

namespace App\Http\Controllers\Tenant\Settings;

use App\Http\Controllers\Controller;
use App\Models\CustomerPortalFaq;
use App\Support\DefaultCustomerPortalFaqs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TenantFaqController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = (int) Auth::user()->tenant_id;
        DefaultCustomerPortalFaqs::ensurePlatformDefaults();

        $hasCustomFaqs = CustomerPortalFaq::where('tenant_id', $tenantId)->exists();
        $query = CustomerPortalFaq::query()
            ->where('tenant_id', $hasCustomFaqs ? $tenantId : null)
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%' . trim((string) $request->input('search')) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('question_en', 'like', $term)
                        ->orWhere('question_bn', 'like', $term);
                });
            })
            ->orderBy('display_order')
            ->orderBy('id');

        $faqs = $query->paginate(20)->withQueryString();
        $categories = DefaultCustomerPortalFaqs::CATEGORIES;

        return view('tenant.settings.faqs', compact('faqs', 'categories', 'hasCustomFaqs'));
    }

    public function importDefaults()
    {
        $tenantId = (int) Auth::user()->tenant_id;
        DefaultCustomerPortalFaqs::cloneDefaultsToTenant($tenantId);

        return back()->with('success', __('Default FAQs imported for your ISP. You can now edit or customize them.'));
    }

    public function store(Request $request)
    {
        $tenantId = (int) Auth::user()->tenant_id;
        DefaultCustomerPortalFaqs::cloneDefaultsToTenant($tenantId);

        $data = $this->validateFaq($request);
        $data['tenant_id'] = $tenantId;

        CustomerPortalFaq::create($data);

        return back()->with('success', __('FAQ added successfully.'));
    }

    public function update(Request $request, CustomerPortalFaq $faq)
    {
        $tenantId = (int) Auth::user()->tenant_id;
        abort_unless((int) $faq->tenant_id === $tenantId, 403);

        $faq->update($this->validateFaq($request));

        return back()->with('success', __('FAQ updated successfully.'));
    }

    public function toggleStatus(CustomerPortalFaq $faq)
    {
        $tenantId = (int) Auth::user()->tenant_id;
        abort_unless((int) $faq->tenant_id === $tenantId, 403);

        $faq->update(['is_active' => ! $faq->is_active]);

        return back()->with('success', __('FAQ status updated.'));
    }

    public function destroy(CustomerPortalFaq $faq)
    {
        $tenantId = (int) Auth::user()->tenant_id;
        abort_unless((int) $faq->tenant_id === $tenantId, 403);

        $faq->delete();

        return back()->with('success', __('FAQ deleted successfully.'));
    }

    private function validateFaq(Request $request): array
    {
        $data = $request->validate([
            'category' => ['required', 'string', Rule::in(DefaultCustomerPortalFaqs::CATEGORIES)],
            'question_en' => ['required', 'string', 'max:255'],
            'question_bn' => ['required', 'string', 'max:255'],
            'answer_en' => ['required', 'string', 'max:3000'],
            'answer_bn' => ['required', 'string', 'max:3000'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $data['display_order'] = (int) ($data['display_order'] ?? 0);
        $data['show_on_dashboard'] = $request->boolean('show_on_dashboard');
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
