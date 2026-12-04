<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Privacy-preserving location-based currency resolver.
 * Uses Cloudflare edge country header (CF-IPCountry) and browser Accept-Language locale
 * with zero external IP geolocation API calls.
 */
final class CurrencyResolver
{
    public const GLOBAL_DEFAULT = 'USD';

    /** @var array<int, string> */
    private const SPLASH_CURRENCIES = ['USD', 'EUR', 'GBP', 'MYR'];

    /**
     * ISO-3166-1 alpha-2 country code to ISO-4217 currency code mapping.
     *
     * @var array<string, string>
     */
    private const COUNTRY_TO_CURRENCY = [
        'US' => 'USD', 'PR' => 'USD', 'GU' => 'USD', 'VI' => 'USD', 'EC' => 'USD', 'PA' => 'USD',
        'GB' => 'GBP', 'UK' => 'GBP',
        'MY' => 'MYR',
        'SG' => 'SGD',
        'AU' => 'AUD',
        'CA' => 'CAD',
        'JP' => 'JPY',
        'CN' => 'CNY',
        'HK' => 'HKD',
        'IN' => 'INR',
        'CH' => 'CHF', 'LI' => 'CHF',
        'KR' => 'KRW',
        'TW' => 'TWD',
        'TH' => 'THB',
        'ID' => 'IDR',
        'PH' => 'PHP',
        'SA' => 'SAR',
        'AE' => 'AED',
        'QA' => 'QAR',
        'KW' => 'KWD',
        'EG' => 'EGP',
        'ZA' => 'ZAR',
        'NG' => 'NGN',
        'KE' => 'KES',
        'SE' => 'SEK',
        'NO' => 'NOK',
        'DK' => 'DKK',
        'NZ' => 'NZD',
        'TR' => 'TRY',
        'BR' => 'BRL',
        'MX' => 'MXN',
        'PK' => 'PKR',
        'BD' => 'BDT',
        // Eurozone
        'AT' => 'EUR', 'BE' => 'EUR', 'CY' => 'EUR', 'DE' => 'EUR', 'EE' => 'EUR',
        'ES' => 'EUR', 'FI' => 'EUR', 'FR' => 'EUR', 'GR' => 'EUR', 'HR' => 'EUR',
        'IE' => 'EUR', 'IT' => 'EUR', 'LT' => 'EUR', 'LU' => 'EUR', 'LV' => 'EUR',
        'MT' => 'EUR', 'NL' => 'EUR', 'PT' => 'EUR', 'SI' => 'EUR', 'SK' => 'EUR',
    ];

    /**
     * Resolve the best supported billing currency for an HTTP request.
     */
    public static function resolveForRequest(?Request $request = null, string $fallback = self::GLOBAL_DEFAULT): string
    {
        if ($request === null) {
            return $fallback;
        }

        $fromHeader = self::fromCountryHeader($request);
        if ($fromHeader !== null) {
            return $fromHeader;
        }

        $fromLocale = self::fromAcceptLanguage((string) $request->header('Accept-Language', ''));

        return $fromLocale ?? $fallback;
    }

    /**
     * Resolve the initial currency pill shown on the public landing page preview.
     */
    public static function resolveSplashCurrency(?Request $request = null): string
    {
        $resolved = self::resolveForRequest($request, self::GLOBAL_DEFAULT);

        return in_array($resolved, self::SPLASH_CURRENCIES, true) ? $resolved : self::GLOBAL_DEFAULT;
    }

    public static function fromCountryCode(?string $countryCode): ?string
    {
        if ($countryCode === null) {
            return null;
        }

        $code = strtoupper(trim($countryCode));
        if ($code === '' || $code === 'XX' || $code === 'T1') {
            return null;
        }

        $currency = self::COUNTRY_TO_CURRENCY[$code] ?? null;
        if ($currency === null) {
            return null;
        }

        return array_key_exists($currency, CurrencyCatalog::all()) ? $currency : null;
    }

    private static function fromCountryHeader(Request $request): ?string
    {
        foreach (['CF-IPCountry', 'X-Country-Code', 'X-Vercel-IP-Country'] as $header) {
            $currency = self::fromCountryCode($request->header($header));
            if ($currency !== null) {
                return $currency;
            }
        }

        return null;
    }

    private static function fromAcceptLanguage(string $header): ?string
    {
        if (trim($header) === '') {
            return null;
        }

        foreach (explode(',', $header) as $segment) {
            $tag = trim(explode(';', $segment)[0]);
            if (preg_match('/^[a-z]{2,3}[-_]([a-z]{2})$/i', $tag, $matches) === 1) {
                $currency = self::fromCountryCode($matches[1]);
                if ($currency !== null) {
                    return $currency;
                }
            }
        }

        return null;
    }
}
