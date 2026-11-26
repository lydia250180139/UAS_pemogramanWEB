<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class CurrencyService
{
    public function defaultCurrencyForCountry(?string $country): string
    {
        if (! $country) {
            return 'USD';
        }

        $map = config('nextrack.country_currencies', []);

        return $map[$country] ?? 'USD';
    }

    public function supportedCurrencies(): array
    {
        return config('nextrack.currencies', []);
    }

    public function isSupported(string $currencyCode): bool
    {
        return array_key_exists(strtoupper($currencyCode), $this->supportedCurrencies());
    }

    public function format(float|int|string|null $amount, ?string $currencyCode): string
    {
        if ($amount === null) {
            return '-';
        }

        $code = strtoupper($currencyCode ?: 'USD');
        $meta = $this->supportedCurrencies()[$code] ?? [
            'decimals' => 2,
            'decimal_separator' => '.',
            'thousands_separator' => ',',
        ];

        $numeric = (float) $amount;
        $decimals = (int) $meta['decimals'];

        // Keep clean display for whole amounts in currencies like EUR/SGD/MYR if fractional part is zero,
        // while preserving exact decimal formatting for fractional amounts.
        $formatted = number_format(
            $numeric,
            $decimals,
            $meta['decimal_separator'],
            $meta['thousands_separator']
        );

        return "{$code} {$formatted}";
    }

    /**
     * Convert currency only via live external exchange-rate API.
     * Never silently fabricates a rate; falls back to original value + code on failure.
     */
    public function convert(float $amount, string $fromCurrency, string $toCurrency): array
    {
        $from = strtoupper($fromCurrency);
        $to = strtoupper($toCurrency);

        if ($from === $to) {
            return [
                'converted' => true,
                'original_amount' => $amount,
                'original_currency' => $from,
                'original_formatted' => $this->format($amount, $from),
                'converted_amount' => $amount,
                'target_currency' => $to,
                'converted_formatted' => $this->format($amount, $to),
                'rate' => 1.0,
                'updated_at' => now('UTC')->toIso8601String(),
                'source' => 'identity',
                'error' => null,
            ];
        }

        $apiUrl = config('nextrack.external_apis.exchange_rate.url');
        $timeout = (int) config('nextrack.external_apis.exchange_rate.timeout', 8);

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->get($apiUrl, [
                    'amount' => $amount,
                    'from' => $from,
                    'to' => $to,
                ]);

            if (! $response->successful()) {
                return $this->fallbackResult($amount, $from, $to, 'Exchange rate service returned HTTP '.$response->status());
            }

            $payload = $response->json();
            $convertedAmount = $payload['rates'][$to] ?? null;

            if ($convertedAmount === null || ! is_numeric($convertedAmount) || $amount == 0.0) {
                return $this->fallbackResult($amount, $from, $to, 'Exchange rate unavailable for pair '.$from.'/'.$to);
            }

            $convertedFloat = (float) $convertedAmount;
            $rate = round($convertedFloat / $amount, 6);

            return [
                'converted' => true,
                'original_amount' => $amount,
                'original_currency' => $from,
                'original_formatted' => $this->format($amount, $from),
                'converted_amount' => $convertedFloat,
                'target_currency' => $to,
                'converted_formatted' => $this->format($convertedFloat, $to),
                'rate' => $rate,
                'updated_at' => $payload['date'] ?? now('UTC')->toDateString(),
                'source' => 'frankfurter',
                'error' => null,
            ];
        } catch (Throwable $e) {
            return $this->fallbackResult($amount, $from, $to, 'Unable to reach exchange rate API.');
        }
    }

    private function fallbackResult(float $amount, string $from, string $to, string $error): array
    {
        return [
            'converted' => false,
            'original_amount' => $amount,
            'original_currency' => $from,
            'original_formatted' => $this->format($amount, $from),
            'converted_amount' => null,
            'target_currency' => $to,
            'converted_formatted' => $this->format($amount, $from),
            'rate' => null,
            'updated_at' => null,
            'source' => 'fallback',
            'error' => $error,
        ];
    }
}
