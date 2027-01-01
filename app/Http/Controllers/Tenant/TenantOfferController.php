<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\TenantOffer;
use Illuminate\Http\Request;

class TenantOfferController extends Controller
{
    private function ensureIspScope(): int
    {
        $user = auth()->user();
        abort_if($user?->reseller_id !== null, 403, __('Reseller accounts cannot access ISP Special Offers.'));

        return (int) $user->tenant_id;
    }

    public function index(Request $request)
    {
        $tenantId = $this->ensureIspScope();
        $canManageOffers = (bool) (auth()->user()?->hasPermission('settings.offers_manage'));

        if (! \Illuminate\Support\Facades\Schema::hasTable('tenant_offers')) {
            $offers = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);
            $stats = ['total' => 0, 'active' => 0, 'inactive' => 0];

            return view('tenant.offers.index', compact('offers', 'stats', 'canManageOffers'));
        }

        $stats = [
            'total' => TenantOffer::where('tenant_id', $tenantId)->count(),
            'active' => TenantOffer::where('tenant_id', $tenantId)->where('is_active', true)->count(),
            'inactive' => TenantOffer::where('tenant_id', $tenantId)->where('is_active', false)->count(),
        ];

        $query = TenantOffer::where('tenant_id', $tenantId)
            ->orderBy('sort_order')
            ->latest('id');

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('badge_text', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $perPage = in_array((int) $request->input('per_page', 15), [15, 25, 50, 100], true)
            ? (int) $request->input('per_page', 15)
            : 15;

        $offers = $query->paginate($perPage)->withQueryString();

        return view('tenant.offers.index', compact('offers', 'stats', 'canManageOffers'));
    }

    public function store(Request $request)
    {
        $tenantId = $this->ensureIspScope();
        $data = $this->validatedData($request);
        $data['tenant_id'] = $tenantId;

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store("tenant-offers/{$tenantId}", 'public');
        }

        TenantOffer::create($data);

        return back()->with('success', __('Offer created successfully.'));
    }

    public function update(Request $request, TenantOffer $offer)
    {
        $tenantId = $this->ensureIspScope();
        abort_unless((int) $offer->tenant_id === $tenantId, 403);

        $data = $this->validatedData($request);

        if ($request->hasFile('thumbnail')) {
            if ($offer->thumbnail_path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($offer->thumbnail_path);
            }
            $data['thumbnail_path'] = $request->file('thumbnail')->store("tenant-offers/{$offer->tenant_id}", 'public');
        }

        $offer->update($data);

        return back()->with('success', __('Offer updated successfully.'));
    }

    public function toggle(TenantOffer $offer)
    {
        $tenantId = $this->ensureIspScope();
        abort_unless((int) $offer->tenant_id === $tenantId, 403);

        $offer->update(['is_active' => ! $offer->is_active]);

        return back()->with('success', __('Offer status updated.'));
    }

    public function destroy(TenantOffer $offer)
    {
        $tenantId = $this->ensureIspScope();
        abort_unless((int) $offer->tenant_id === $tenantId, 403);

        if ($offer->thumbnail_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($offer->thumbnail_path);
        }

        $offer->delete();

        return back()->with('success', __('Offer deleted successfully.'));
    }

    private function validatedData(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'badge_text' => ['nullable', 'string', 'max:60'],
            'discount_text' => ['nullable', 'string', 'max:60'],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'cta_url' => ['nullable', 'string', 'max:500'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        unset($validated['thumbnail']);
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        return $validated;
    }
}
