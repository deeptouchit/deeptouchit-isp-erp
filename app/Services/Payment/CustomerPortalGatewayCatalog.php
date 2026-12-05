<?php

namespace App\Services\Payment;

use App\Models\PaymentGateway;
use App\Models\Setting;
use App\Models\Tenant;

final class CustomerPortalGatewayCatalog
{
    /** @return array<string, array{name:string, enabled:bool, adapter:bool}> */
    public function forTenant(Tenant $tenant): array
    {
        $configured = PaymentGateway::query()->whereIn('slug', ['bkash', 'nagad', 'sslcommerz', 'stripe'])->get()->keyBy('slug');
        $settings = ['bkash' => 'bkash_enabled', 'nagad' => 'nagad_enabled', 'sslcommerz' => 'sslcommerz_enabled', 'stripe' => 'stripe_enabled'];
        $adapters = ['bkash' => true, 'nagad' => false, 'sslcommerz' => false, 'stripe' => false];

        $catalog = [];
        foreach ($settings as $slug => $setting) {
            $gateway = $configured->get($slug);
            $catalog[$slug] = [
                'name' => $gateway?->name ?: ucfirst($slug),
                'enabled' => (bool) Setting::get($setting, $gateway?->is_active ?? ($slug === 'bkash'), $tenant->id),
                'adapter' => $adapters[$slug],
            ];
        }
        return $catalog;
    }

    public function enabledForTenant(Tenant $tenant, string $slug): bool
    {
        return ($this->forTenant($tenant)[strtolower($slug)]['enabled'] ?? false) === true;
    }
}
