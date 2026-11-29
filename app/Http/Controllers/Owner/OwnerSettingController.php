<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OwnerSettingController extends Controller
{
    private const LOCALIZATION_RULES = [
        'app_timezone' => ['required', 'timezone'],
        'app_locale' => ['required', 'in:en,bn'],
        'date_format' => ['required', 'in:d M Y,d/m/Y,Y-m-d,"M d, Y",d-m-Y'],
        'time_format' => ['required', 'in:h:i A,H:i,h:i:s A'],
        'currency_code' => ['required', 'regex:/\A[A-Z]{3}\z/'],
        'currency_symbol' => ['required', 'string', 'max:12', 'not_regex:/[\p{C}<>]/u'],
        'currency_position' => ['required', 'in:left,right'],
        'currency_decimals' => ['required', 'integer', 'in:0,2'],
        'thousand_separator' => ['required', 'in:",",.,space', 'different:decimal_separator'],
        'decimal_separator' => ['required', 'in:",",.'],
    ];

    public function updateLocalization(Request $request)
    {
        $values = $request->validate(self::LOCALIZATION_RULES);

        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                Setting::set($key, (string) $value, 'localization', null);
            }
        });

        return redirect()->route('owner.settings.localization')->with('success', __('Localization settings saved.'));
    }

    public function index(string $section = 'branding')
    {
        $sections = ['branding', 'localization', 'footer', 'saas_policy', 'support', 'system_notice'];
        abort_unless(in_array($section, $sections, true), 404);
        $settings = Setting::whereNull('tenant_id')
            ->get(['key', 'value'])
            ->mapWithKeys(fn (Setting $setting) => [
                $setting->key => Setting::get($setting->key, $setting->value),
            ])
            ->toArray();

        if ($section === 'saas_policy') {
            $policy = app(\App\Services\Billing\AutomationEngineService::class)->getPolicy();
            $settings['invoice_generate_days_before'] = $policy['invoice_lead_days'];
            $settings['billing_grace_days'] = $policy['grace_period_days'];
            $settings['auto_suspend_tenant'] = $policy['auto_suspend_enabled'] ? '1' : '0';
        }

        return view('owner.settings.index', compact('settings', 'section'));
    }

    public function update(Request $request, string $section)
    {
        $rules = match ($section) {
            'branding' => [
                'app_name' => 'required|string|max:120',
                'app_short_name' => 'required|string|max:40',
                'app_tagline' => 'nullable|string|max:255',
                'app_website_url' => 'nullable|url:http,https|max:255',
                'login_screen_title' => 'nullable|string|max:120',
                'app_logo' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
                'app_favicon' => 'nullable|file|mimes:ico,png|max:1024',
            ],
            'footer' => [
                'footer_copyright_text' => 'nullable|string|max:255',
                'app_version' => 'nullable|string|max:60',
                'footer_developed_by' => 'nullable|string|max:255',
                'footer_developer_url' => 'nullable|url:http,https|max:255',
                'customer_portal_footer' => 'nullable|string|max:255',
                'show_developer_credit' => 'nullable|boolean',
            ],
            'saas-policy' => [
                'default_trial_days' => 'required|integer|between:1,365',
                'billing_grace_days' => 'required|integer|between:0,30',
                'invoice_generate_days_before' => 'required|integer|between:1,30',
                'invoice_prefix' => 'required|string|max:20|regex:/\A[A-Za-z0-9_-]+\z/',
                'auto_suspend_tenant' => 'required|boolean',
            ],
            'support' => [
                'support_email' => 'required|email|max:255',
                'support_phone' => 'nullable|string|max:32|regex:/\A[+0-9(). -]+\z/',
                'company_address' => 'nullable|string|max:255',
            ],
            'system-notice' => [
                'maintenance_mode' => 'nullable|boolean',
                'maintenance_message' => 'required_if:maintenance_mode,1|nullable|string|max:1000',
                'announcement_enabled' => 'nullable|boolean',
                'announcement_text' => 'required_if:announcement_enabled,1|nullable|string|max:500',
            ],
            default => abort(404),
        };
        $values = $request->validate($rules);
        $checkboxes = array_intersect(array_keys($rules), [
            'show_developer_credit', 'maintenance_mode', 'announcement_enabled',
        ]);
        foreach ($checkboxes as $key) {
            $values[$key] = $request->boolean($key) ? '1' : '0';
        }

        $newFiles = [];
        try {
            foreach (['app_logo', 'app_favicon'] as $key) {
                if (!isset($values[$key])) {
                    unset($values[$key]);
                    continue;
                }
                $file = $values[$key];
                $filename = Str::uuid().'.'.$file->extension();
                $storedPath = Storage::disk('public')->putFileAs('branding', $file, $filename);
                if (! $storedPath) {
                    throw new \RuntimeException("Unable to store {$key}.");
                }
                $values[$key] = Storage::disk('public')->url($storedPath);
                $newFiles[] = $storedPath;
            }

            DB::transaction(function () use ($values, $section): void {
                foreach ($values as $key => $value) {
                    Setting::set($key, (string) $value, str_replace('-', '_', $section), null);
                }
                app(\App\Services\Audit\TenantAuditService::class)->log(
                    null, 'platform_settings_updated', 'Updated platform '.$section.' settings.',
                    ['section' => $section, 'keys' => array_keys($values)]
                );
            });
        } catch (\Throwable $exception) {
            foreach ($newFiles as $newFile) {
                Storage::disk('public')->delete($newFile);
            }
            report($exception);

            return back()->withInput()->withErrors(['settings' => __('Settings could not be saved.')]);
        }

        return redirect()->route('owner.settings.'.$section)->with('success', __('Platform settings saved.'));
    }
}
