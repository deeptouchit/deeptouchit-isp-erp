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
        $configured = PaymentGateway::query()
            ->whereIn('slug', ['bkash', 'nagad', 'rocket', 'card', 'sslcommerz', 'stripe'])
            ->get()
            ->keyBy('slug');

        $bkashGw = $configured->get('bkash');
        $nagadGw = $configured->get('nagad');
        $rocketGw = $configured->get('rocket');
        $cardGw = $configured->get('card') ?? $configured->get('sslcommerz') ?? $configured->get('stripe');

        $logoUrlFor = static function (string $slug) use ($tenant): ?string {
            $path = trim((string) Setting::get("gateway_logo_{$slug}", '', $tenant->id));
            return $path !== '' ? asset('storage/' . ltrim($path, '/')) : null;
        };

        return [
            'bkash' => [
                'name' => 'bKash',
                'enabled' => (bool) Setting::get('bkash_enabled', $bkashGw?->is_active ?? true, $tenant->id),
                'adapter' => true,
                'logo_url' => $logoUrlFor('bkash'),
            ],
            'nagad' => [
                'name' => 'Nagad',
                'enabled' => (bool) Setting::get('nagad_enabled', $nagadGw?->is_active ?? false, $tenant->id),
                'adapter' => false,
                'logo_url' => $logoUrlFor('nagad'),
            ],
            'rocket' => [
                'name' => 'Rocket',
                'enabled' => (bool) Setting::get('rocket_enabled', $rocketGw?->is_active ?? false, $tenant->id),
                'adapter' => false,
                'logo_url' => $logoUrlFor('rocket'),
            ],
            'card' => [
                'name' => 'Card',
                'enabled' => (bool) (
                    Setting::get('card_enabled', null, $tenant->id)
                    ?? Setting::get('sslcommerz_enabled', null, $tenant->id)
                    ?? Setting::get('stripe_enabled', $cardGw?->is_active ?? false, $tenant->id)
                ),
                'adapter' => false,
                'logo_url' => $logoUrlFor('card'),
            ],
        ];
    }

    public function enabledForTenant(Tenant $tenant, string $slug): bool
    {
        $key = strtolower($slug);
        if (in_array($key, ['sslcommerz', 'stripe'], true)) {
            $key = 'card';
        }

        return ($this->forTenant($tenant)[$key]['enabled'] ?? false) === true;
    }
}
