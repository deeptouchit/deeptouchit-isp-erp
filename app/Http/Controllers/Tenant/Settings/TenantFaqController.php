<?php

namespace App\Http\Controllers\Tenant\Settings;

use App\Http\Controllers\Controller;
use App\Models\CustomerPortalFaq;
use App\Support\DefaultCustomerPortalFaqs;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TenantFaqController extends Controller
{
    private function ensureIspScope(): int
    {
        $user = Auth::user();
        abort_if($user?->reseller_id !== null, 403, __('Reseller accounts cannot access ISP Customer Portal FAQs.'));

        return (int) $user->tenant_id;
    }

    public function index(Request $request)
    {
        $tenantId = $this->ensureIspScope();
        DefaultCustomerPortalFaqs::cloneDefaultsToTenant($tenantId);

        $perPage = in_array((int) $request->input('per_page', 15), [10, 15, 25, 50, 100], true)
            ? (int) $request->input('per_page', 15)
            : 15;

        $baseQuery = CustomerPortalFaq::query()->where('tenant_id', $tenantId);

        $kpis = [
            'total' => (clone $baseQuery)->count(),
            'active' => (clone $baseQuery)->where('is_active', true)->count(),
            'dashboard' => (clone $baseQuery)->where('show_on_dashboard', true)->where('is_active', true)->count(),
            'inactive' => (clone $baseQuery)->where('is_active', false)->count(),
        ];

        $faqs = (clone $baseQuery)
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('status'), function ($q) use ($request): void {
                if ($request->input('status') === 'active') {
                    $q->where('is_active', true);
                } elseif ($request->input('status') === 'inactive') {
                    $q->where('is_active', false);
                } elseif ($request->input('status') === 'dashboard') {
                    $q->where('show_on_dashboard', true);
                }
            })
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%' . trim((string) $request->input('search')) . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('question_en', 'like', $term)
                        ->orWhere('question_bn', 'like', $term)
                        ->orWhere('category', 'like', $term);
                });
            })
            ->orderBy('display_order')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        $categories = DefaultCustomerPortalFaqs::CATEGORIES;

        $publicPaymentOtpEnabled = filter_var(Setting::get('public_payment_otp_enabled', true, $tenantId), FILTER_VALIDATE_BOOLEAN);
        $canManageFaqs = (bool) (Auth::user()?->hasPermission('settings.faqs_manage'));

        return view('tenant.settings.faqs', compact('faqs', 'categories', 'kpis', 'perPage', 'publicPaymentOtpEnabled', 'canManageFaqs'));
    }

    public function updatePublicPaymentOtp(Request $request)
    {
        $tenantId = $this->ensureIspScope();
        $enabled = $request->boolean('public_payment_otp_enabled');
        Setting::set('public_payment_otp_enabled', $enabled ? '1' : '0', 'customer_portal', $tenantId);
        return back()->with('success', __('Public payment mobile OTP setting updated.'));
    }

    public function importDefaults()
    {
        $tenantId = $this->ensureIspScope();
        DefaultCustomerPortalFaqs::cloneDefaultsToTenant($tenantId);

        return back()->with('success', __('Default FAQs imported for your ISP. You can now edit or customize them.'));
    }

    public function store(Request $request)
    {
        $tenantId = $this->ensureIspScope();
        DefaultCustomerPortalFaqs::cloneDefaultsToTenant($tenantId);

        $data = $this->validateFaq($request);
        $data['tenant_id'] = $tenantId;

        CustomerPortalFaq::create($data);

        return back()->with('success', __('FAQ added successfully.'));
    }

    public function update(Request $request, CustomerPortalFaq $faq)
    {
        $tenantId = $this->ensureIspScope();
        abort_unless((int) $faq->tenant_id === $tenantId, 403);

        $faq->update($this->validateFaq($request));

        return back()->with('success', __('FAQ updated successfully.'));
    }

    public function toggleStatus(CustomerPortalFaq $faq)
    {
        $tenantId = $this->ensureIspScope();
        abort_unless((int) $faq->tenant_id === $tenantId, 403);

        $faq->update(['is_active' => ! $faq->is_active]);

        return back()->with('success', __('FAQ status updated.'));
    }

    public function destroy(CustomerPortalFaq $faq)
    {
        $tenantId = $this->ensureIspScope();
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
