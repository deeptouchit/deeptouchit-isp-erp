<?php

use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

if (! function_exists('customer_username_prefix')) {
    /**
     * Convert a customer name to a stable four-letter Latin username prefix.
     */
    function customer_username_prefix(?string $name): string
    {
        $transliteration = [
            'অ' => 'o', 'আ' => 'a', 'ই' => 'i', 'ঈ' => 'i', 'উ' => 'u', 'ঊ' => 'u', 'এ' => 'e', 'ঐ' => 'oi', 'ও' => 'o', 'ঔ' => 'ou',
            'ক' => 'k', 'খ' => 'kh', 'গ' => 'g', 'ঘ' => 'gh', 'ঙ' => 'ng', 'চ' => 'ch', 'ছ' => 'chh', 'জ' => 'j', 'ঝ' => 'jh', 'ঞ' => 'n',
            'ট' => 't', 'ঠ' => 'th', 'ড' => 'd', 'ঢ' => 'dh', 'ণ' => 'n', 'ত' => 't', 'থ' => 'th', 'দ' => 'd', 'ধ' => 'dh', 'ন' => 'n',
            'প' => 'p', 'ফ' => 'f', 'ব' => 'b', 'ভ' => 'bh', 'ম' => 'm', 'য' => 'j', 'র' => 'r', 'ল' => 'l', 'শ' => 'sh', 'ষ' => 'sh', 'স' => 's', 'হ' => 'h',
            'ড়' => 'r', 'ঢ়' => 'rh', 'য়' => 'y', 'ং' => 'ng', 'ঃ' => 'h', 'ঁ' => 'n', '্' => '', 'া' => 'a', 'ি' => 'i', 'ী' => 'i', 'ু' => 'u', 'ূ' => 'u', 'ে' => 'e', 'ৈ' => 'oi', 'ো' => 'o', 'ৌ' => 'ou',
        ];
        $normalizedName = str_replace(["\u{099C}", "\u{099D}"], ['z', 'zh'], trim((string) $name));
        $firstWord = preg_split('/\s+/u', $normalizedName, 2)[0] ?? '';
        $latin = Str::lower(strtr($firstWord, $transliteration));
        $latin = preg_replace('/[^a-z0-9]+/', '', $latin) ?: 'user';

        return substr(str_pad($latin, 4, 'x'), 0, 4);
    }
}

if (! function_exists('normalize_bd_mobile')) {
    /**
     * Normalize a Bangladesh mobile number to the canonical 01XXXXXXXXX form.
     */
    function normalize_bd_mobile(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', trim((string) $phone)) ?: '';

        if (str_starts_with($digits, '00880')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '880')) {
            $digits = '0' . substr($digits, 3);
        }

        if (preg_match('/^01[3-9]\d{8}$/', $digits) !== 1) {
            return null;
        }

        return $digits;
    }
}

if (! function_exists('platform_date')) {
    function platform_date(mixed $value, bool $withTime = false): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $format = Setting::get('date_format', 'd M Y');
        if ($withTime) {
            $format .= ' '.Setting::get('time_format', 'h:i A');
        }

        return CarbonImmutable::parse($value)->setTimezone(config('app.timezone'))->format($format);
    }
}

if (! function_exists('currency')) {
    /**
     * Format an amount using the configured global currency settings.
     */
    function currency(int|float|string|null $amount): string
    {
        $symbol = (string) Setting::get('currency_symbol', '৳');
        $position = (string) Setting::get('currency_position', 'left');
        $decimals = (int) Setting::get('currency_decimals', 2);
        $thousandSeparator = (string) Setting::get('thousand_separator', ',');
        $decimalSeparator = (string) Setting::get('decimal_separator', '.');

        if ($thousandSeparator === 'space') {
            $thousandSeparator = ' ';
        }

        $value = is_numeric($amount)
            ? number_format((float) $amount, $decimals, $decimalSeparator, $thousandSeparator)
            : (string) ($amount ?? '0');

        return $position === 'right'
            ? $value . ' ' . $symbol
            : $symbol . ' ' . $value;
    }
}
