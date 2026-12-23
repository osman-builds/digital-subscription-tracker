<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FxRateService
{
    /**
     * Keep cached FX rates available for 24h while `fx:refresh` refreshes every 6h in the background,
     * ensuring live user page loads never stall on an upstream HTTP fetch.
     */
    private const CACHE_TTL_SECONDS = 86400;

    private const FALLBACK_RETRY_TTL_SECONDS = 600;

    private const HTTP_CONNECT_TIMEOUT_SECONDS = 0.8;

    private const HTTP_TIMEOUT_SECONDS = 1.5;

    private const CACHE_KEY = 'fx_rates_myr';

    private const TARGET = 'MYR';

    private const BUCKET_RESTRICTED = 'restricted';

    private const BUCKET_STANDARD = 'standard';

    /** @var array<string, array<string, float>> */
    private array $memoizedRates = [];

    private ?string $memoizedLastUpdated = null;

    private bool $lastUpdatedLoaded = false;

    /**
     * Get exchange rates with MYR as the base (how many MYR per 1 foreign unit).
     * Falls back to hardcoded approximates if API is unavailable.
     *
     * @return array<string, float> e.g. ['USD' => 4.47, 'EUR' => 4.85, ...]
     */
    public function getRates(): array
    {
        $restricted = auth()->check() && (auth()->user()->isSandbox() || ! auth()->user()->hasRealVerifiedEmail());
        $bucket = $restricted ? self::BUCKET_RESTRICTED : self::BUCKET_STANDARD;

        if (isset($this->memoizedRates[$bucket])) {
            return $this->memoizedRates[$bucket];
        }

        $rates = $restricted
            ? $this->loadCachedOrFallbackRates()
            : $this->loadOrFetchRates();

        $this->memoizedRates[$bucket] = $rates;

        return $rates;
    }

    /**
     * Load cached FX rates or fetch from upstream, respecting the shorter retry TTL on fallback.
     *
     * @return array<string, float>
     */
    private function loadOrFetchRates(): array
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        $rates = $this->fetchFromApi();
        $isFallback = (bool) Cache::get(self::CACHE_KEY.'_is_fallback', false);
        $ttl = $isFallback ? self::FALLBACK_RETRY_TTL_SECONDS : self::CACHE_TTL_SECONDS;
        Cache::put(self::CACHE_KEY, $rates, $ttl);

        return $rates;
    }

    /**
     * Convert currency strictly using cached/fallback rates without triggering external API calls.
     */
    public function convertForSandbox(float $amount, string $from, string $to): float
    {
        $from = strtoupper(trim($from));
        $to = strtoupper(trim($to));

        if ($from === $to) {
            return round($amount, 2);
        }

        $rates = $this->memoizedRates[self::BUCKET_RESTRICTED] ??= $this->loadCachedOrFallbackRates();

        $myr = $from === self::TARGET ? $amount : $amount * ($rates[$from] ?? 1.0);
        if ($to === self::TARGET) {
            return round($myr, 2);
        }

        $rateTo = $rates[$to] ?? 0;

        return $rateTo > 0 ? round($myr / $rateTo, 2) : round($myr, 2);
    }

    /**
     * Convert an amount in a given currency to MYR.
     */
    public function toMyr(float $amount, string $currency): float
    {
        $currency = strtoupper(trim($currency));

        if ($currency === self::TARGET) {
            return $amount;
        }

        $rates = $this->getRates();

        if (! isset($rates[$currency])) {
            Log::warning("FxRateService: Unknown currency [{$currency}], returning original amount");

            return $amount;
        }

        return round($amount * $rates[$currency], 2);
    }

    /**
     * Convert an amount between any two supported currencies.
     */
    public function convert(float $amount, string $from, string $to): float
    {
        $from = strtoupper(trim($from));
        $to = strtoupper(trim($to));

        if ($from === $to) {
            return round($amount, 2);
        }

        $amountInMyr = $this->toMyr($amount, $from);
        $rateTo = $this->getRates()[$to] ?? null;

        if ($to !== self::TARGET && $rateTo > 0) {
            return round($amountInMyr / $rateTo, 2);
        }

        if ($to !== self::TARGET) {
            Log::warning("FxRateService: Unknown target currency [{$to}], returning MYR equivalent");
        }

        return round($amountInMyr, 2);
    }

    /**
     * Get the exact conversion multiplier between two currencies without mutating external state.
     */
    public function rate(string $from, string $to): float
    {
        $from = strtoupper(trim($from));
        $to = strtoupper(trim($to));
        $result = 1.0;

        if ($from !== $to) {
            $rates = $this->getRates();
            $fromToMyr = $from === self::TARGET ? 1.0 : (float) ($rates[$from] ?? 0.0);

            if ($fromToMyr > 0) {
                $toToMyr = (float) ($rates[$to] ?? 0.0);
                $result = ($to === self::TARGET || $toToMyr <= 0)
                    ? round($fromToMyr, 6)
                    : round($fromToMyr / $toToMyr, 6);
            }
        }

        return $result;
    }

    /**
     * Get a human-readable currency symbol or code.
     */
    public function symbol(string $currency): string
    {
        return match (strtoupper(trim($currency))) {
            'MYR' => 'RM',
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'SGD' => 'S$',
            'AUD' => 'A$',
            'CAD' => 'C$',
            'JPY', 'CNY' => '¥',
            'HKD' => 'HK$',
            'INR' => '₹',
            'KRW' => '₩',
            'TWD' => 'NT$',
            'IDR' => 'Rp',
            'PHP' => '₱',
            'VND' => '₫',
            'TRY' => '₺',
            'BRL' => 'R$',
            'MXN' => 'MX$',
            'PLN' => 'zł',
            'NGN' => '₦',
            'PKR' => '₨',
            'BDT' => '৳',
            'KES' => 'KSh',
            'CHF' => 'CHF',
            'NZD' => 'NZ$',
            default => strtoupper(trim($currency)),
        };
    }

    /**
     * Force refresh the cached rates.
     */
    public function refresh(): array
    {
        $this->memoizedRates = [];
        $this->memoizedLastUpdated = null;
        $this->lastUpdatedLoaded = false;
        Cache::forget(self::CACHE_KEY);

        return $this->getRates();
    }

    /**
     * Return when the cache was last updated.
     */
    public function lastUpdated(): ?string
    {
        if ($this->lastUpdatedLoaded) {
            return $this->memoizedLastUpdated;
        }

        $timestamp = Cache::get(self::CACHE_KEY.'_updated_at');

        if ($timestamp === null) {
            $restricted = auth()->check() && (auth()->user()->isSandbox() || ! auth()->user()->hasRealVerifiedEmail());
            if (! $restricted) {
                $this->getRates();
                $timestamp = Cache::get(self::CACHE_KEY.'_updated_at');
            }
        }

        $this->memoizedLastUpdated = is_string($timestamp) ? $timestamp : null;
        $this->lastUpdatedLoaded = true;

        return $this->memoizedLastUpdated;
    }

    /**
     * @return array<string, float>
     */
    private function loadCachedOrFallbackRates(): array
    {
        $cached = Cache::get(self::CACHE_KEY);

        return is_array($cached) && $cached !== [] ? $cached : $this->fallbackRates();
    }

    /**
     * Determine whether the service is currently operating on fallback rates.
     */
    public function isFallback(): bool
    {
        if (! Cache::has(self::CACHE_KEY)) {
            $this->getRates();
        }

        return (bool) Cache::get(self::CACHE_KEY.'_is_fallback', false);
    }

    // -------------------------------------------------------------------------

    private function fetchFromApi(): array
    {
        $apiKey = config('services.exchangerate.key');
        $baseUrl = config('services.exchangerate.base_url');

        // 1. Try keyed ExchangeRate-API endpoint if an API key is configured
        if (! empty($apiKey)) {
            try {
                $response = Http::connectTimeout(self::HTTP_CONNECT_TIMEOUT_SECONDS)
                    ->timeout(self::HTTP_TIMEOUT_SECONDS)
                    ->get("{$baseUrl}/{$apiKey}/latest/USD");

                if ($response->successful()) {
                    $data = $response->json();

                    if (($data['result'] ?? '') === 'success') {
                        return $this->processApiRates($data['conversion_rates'] ?? $data['rates'] ?? []);
                    }
                }

                Log::warning('FxRateService: Keyed API returned unexpected response, attempting open fallback endpoint.', [
                    'status' => $response->status(),
                ]);
            } catch (\Throwable $e) {
                $sanitizedError = str_replace((string) $apiKey, '[REDACTED]', $e->getMessage());
                Log::warning('FxRateService: Keyed HTTP request failed, trying open public endpoint.', ['error' => $sanitizedError]);
            }
        }

        // 2. Fallback to ExchangeRate-API open public endpoint (requires zero API keys)
        try {
            $openResponse = Http::connectTimeout(self::HTTP_CONNECT_TIMEOUT_SECONDS)
                ->timeout(self::HTTP_TIMEOUT_SECONDS)
                ->get('https://open.er-api.com/v6/latest/USD');

            if ($openResponse->successful()) {
                $data = $openResponse->json();

                if (($data['result'] ?? '') === 'success') {
                    return $this->processApiRates($data['rates'] ?? $data['conversion_rates'] ?? []);
                }
            }

            Log::warning('FxRateService: Open public API returned unexpected response.', [
                'status' => $openResponse->status(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('FxRateService: Open public FX API call failed, dropping to offline fallbacks.', ['error' => $e->getMessage()]);
        }

        // 3. If completely offline/unreachable, drop to hardcoded baseline approximations with short retry cooldown
        Cache::put(self::CACHE_KEY.'_is_fallback', true, self::FALLBACK_RETRY_TTL_SECONDS);
        Cache::put(self::CACHE_KEY.'_updated_at', now()->toDateTimeString(), self::FALLBACK_RETRY_TTL_SECONDS);

        return $this->fallbackRates();
    }

    /**
     * Parse raw USD-based conversion rates, invert to MYR base, and store cache timestamps.
     *
     * @param  array<string, float|int>  $usdRates
     * @return array<string, float>
     */
    private function processApiRates(array $usdRates): array
    {
        if (empty($usdRates)) {
            Cache::put(self::CACHE_KEY.'_is_fallback', true, self::FALLBACK_RETRY_TTL_SECONDS);
            Cache::put(self::CACHE_KEY.'_updated_at', now()->toDateTimeString(), self::FALLBACK_RETRY_TTL_SECONDS);

            return $this->fallbackRates();
        }

        $usdToMyr = (float) ($usdRates[self::TARGET] ?? $this->fallbackRates()['USD']);
        $myrRates = [];

        foreach ($usdRates as $code => $rateFromUsd) {
            $rateFloat = (float) $rateFromUsd;
            if ($rateFloat > 0) {
                $myrRates[(string) $code] = round($usdToMyr / $rateFloat, 6);
            }
        }

        Cache::put(self::CACHE_KEY.'_is_fallback', false, self::CACHE_TTL_SECONDS);
        Cache::put(self::CACHE_KEY.'_updated_at', now()->toDateTimeString(), self::CACHE_TTL_SECONDS);

        return $myrRates;
    }

    /**
     * Hardcoded approximate MYR rates (Oct 2026 estimates) covering all 39 CurrencyCatalog codes
     * when upstream FX API is unavailable or restricted in sandbox mode.
     */
    private function fallbackRates(): array
    {
        return [
            'MYR' => 1.00,
            'USD' => 4.47,
            'EUR' => 4.85,
            'GBP' => 5.70,
            'SGD' => 3.32,
            'AUD' => 2.90,
            'CAD' => 3.25,
            'CHF' => 5.05,
            'NZD' => 2.66,
            'JPY' => 0.030,
            'CNY' => 0.62,
            'HKD' => 0.57,
            'INR' => 0.054,
            'KRW' => 0.0033,
            'TWD' => 0.14,
            'THB' => 0.13,
            'IDR' => 0.00028,
            'PHP' => 0.077,
            'SAR' => 1.19,
            'AED' => 1.22,
            'QAR' => 1.23,
            'KWD' => 14.55,
            'EGP' => 0.092,
            'ZAR' => 0.25,
            'NGN' => 0.0028,
            'KES' => 0.035,
            'SEK' => 0.42,
            'NOK' => 0.41,
            'DKK' => 0.65,
            'TRY' => 0.13,
            'BRL' => 0.78,
            'MXN' => 0.22,
            'PKR' => 0.016,
            'BDT' => 0.037,
            'VND' => 0.00018,
            'PLN' => 1.12,
            'CLP' => 0.0047,
            'COP' => 0.00105,
            'ARS' => 0.0045,
        ];
    }
}
