<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\TenantOffer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class TenantOfferSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('tenant_offers')) {
            return;
        }

        $tenants = Tenant::query()->get();

        foreach ($tenants as $tenant) {
            $portalPackageUrl = route('customer.portal.package', ['tenant' => $tenant->slug], false);
            $portalInvoicesUrl = route('customer.portal.invoices', ['tenant' => $tenant->slug], false);

            $offers = [
                [
                    'title' => 'Early Renewal 10% Cashback',
                    'description' => 'Pay your monthly internet bill before the 5th of the month and enjoy instant 10% cashback on your wallet.',
                    'badge_text' => 'POPULAR',
                    'discount_text' => '10% OFF',
                    'cta_label' => 'Pay Bill Now',
                    'cta_url' => $portalInvoicesUrl,
                    'starts_at' => now()->startOfMonth(),
                    'ends_at' => now()->addMonths(3)->endOfMonth(),
                    'is_active' => true,
                    'sort_order' => 1,
                ],
                [
                    'title' => 'Free Speed Boost Upgrade',
                    'description' => 'Upgrade to our 30+ Mbps fiber package this month and get complimentary 10 Mbps bonus speed for 30 days.',
                    'badge_text' => 'LIMITED',
                    'discount_text' => '+10 Mbps',
                    'cta_label' => 'View Packages',
                    'cta_url' => $portalPackageUrl,
                    'starts_at' => now()->subDays(2),
                    'ends_at' => now()->addMonths(2)->endOfMonth(),
                    'is_active' => true,
                    'sort_order' => 2,
                ],
                [
                    'title' => 'Annual Subscription Saver',
                    'description' => 'Switch to an annual billing cycle and get 2 months of uninterrupted high-speed internet completely free.',
                    'badge_text' => 'BEST VALUE',
                    'discount_text' => '2 Months Free',
                    'cta_label' => 'Upgrade Plan',
                    'cta_url' => $portalPackageUrl,
                    'starts_at' => now()->startOfMonth(),
                    'ends_at' => now()->addMonths(6)->endOfMonth(),
                    'is_active' => true,
                    'sort_order' => 3,
                ],
            ];

            foreach ($offers as $offer) {
                TenantOffer::updateOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'title' => $offer['title'],
                    ],
                    $offer
                );
            }
        }
    }
}
