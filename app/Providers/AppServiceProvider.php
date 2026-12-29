<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\TenantOlt;
use App\Models\TenantRouter;
use App\Observers\NetworkAuditObserver;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 0. Dynamic RBAC Authorization Gate
        Gate::before(function ($user, string $ability) {
            if ($user && method_exists($user, 'isOwner') && ($user->isOwner() || $user->isIspAdmin())) {
                return true;
            }

            if ($user && method_exists($user, 'hasPermission')) {
                return $user->hasPermission($ability);
            }

            return null;
        });

        // 1. Dynamic System Timezone Boot
        try {
            if (Schema::hasTable('settings')) {
                $timezone = Setting::get('app_timezone');
                if (is_string($timezone) && in_array($timezone, timezone_identifiers_list(), true)) {
                    config(['app.timezone' => $timezone]);
                    date_default_timezone_set($timezone);
                }
            }
        } catch (\Throwable $e) {
            // Fail-safe during early migrations
        }

        // 2. Share global settings across all blade views with In-Memory Request Memoization
        View::composer('*', function ($view) {
            static $cachedSettings = null;
            try {
                if (Schema::hasTable('settings')) {
                    if ($cachedSettings === null) {
                        $globalSettings = Setting::whereNull('tenant_id')
                            ->get(['key', 'value'])
                            ->mapWithKeys(fn (Setting $setting) => [
                                $setting->key => Setting::get($setting->key, $setting->value),
                            ])
                            ->toArray();
                        $currencySymbol = $globalSettings['currency_symbol'] ?? '৳';
                        $currencyCode = $globalSettings['currency_code'] ?? 'BDT';
                        $currencyPosition = $globalSettings['currency_position'] ?? 'left';
                        $currencyDecimals = (int)($globalSettings['currency_decimals'] ?? 2);
                        $thousandSep = $globalSettings['thousand_separator'] ?? ',';
                        if ($thousandSep === 'space') {
                            $thousandSep = ' ';
                        }
                        $decimalSep = $globalSettings['decimal_separator'] ?? '.';

                        $cachedSettings = [
                            'globalSettings' => $globalSettings,
                            'currencySymbol' => $currencySymbol,
                            'currencyCode' => $currencyCode,
                            'currencyPosition' => $currencyPosition,
                            'currencyDecimals' => $currencyDecimals,
                            'thousandSeparator' => $thousandSep,
                            'decimalSeparator' => $decimalSep,
                        ];
                    }

                    $view->with($cachedSettings);
                }
            } catch (\Throwable $e) {
                // Fail-safe during early migrations
            }
        });

        View::composer(['customer-portal.dashboard', 'customer-portal.billing.invoices'], function ($view) {
            $view->with('unreadCustomerNotifications', rescue(
                fn () => auth('customer')->user()?->unreadNotifications()->count() ?? 0,
                0,
            ));
        });

        Blade::directive('currency', fn ($expression) => "<?php echo e(currency({$expression})); ?>");

        TenantRouter::observe(NetworkAuditObserver::class);
        TenantOlt::observe(NetworkAuditObserver::class);
        Blade::directive('date', fn ($expression) => "<?php echo e(platform_date({$expression})); ?>");
        Blade::directive('datetime', fn ($expression) => "<?php echo e(platform_date({$expression}, true)); ?>");
    }
}
