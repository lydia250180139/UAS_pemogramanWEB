<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class GeocodingService
{
    public function geocode(string $query): array
    {
        $url = config('nextrack.external_apis.geocoding.url');
        $userAgent = config('nextrack.external_apis.geocoding.user_agent', 'NEXTRACK-Logistics/1.0');
        $timeout = (int) config('nextrack.external_apis.geocoding.timeout', 8);

        try {
            $response = Http::timeout($timeout)
                ->withHeaders([
                    'User-Agent' => $userAgent,
                    'Accept' => 'application/json',
                ])
                ->get($url, [
                    'q' => $query,
                    'format' => 'json',
                    'limit' => 1,
                ]);

            if (! $response->successful()) {
                return [
                    'ok' => false,
                    'latitude' => null,
                    'longitude' => null,
                    'display_name' => null,
                    'error' => 'Geocoding provider returned HTTP '.$response->status(),
                ];
            }

            $results = $response->json();
            if (empty($results) || ! is_array($results) || empty($results[0]['lat']) || empty($results[0]['lon'])) {
                return [
                    'ok' => false,
                    'latitude' => null,
                    'longitude' => null,
                    'display_name' => null,
                    'error' => 'No geocoding coordinates found for the supplied address.',
                ];
            }

            return [
                'ok' => true,
                'latitude' => round((float) $results[0]['lat'], 7),
                'longitude' => round((float) $results[0]['lon'], 7),
                'display_name' => $results[0]['display_name'] ?? $query,
                'error' => null,
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'latitude' => null,
                'longitude' => null,
                'display_name' => null,
                'error' => 'Geocoding service request timed out or failed.',
            ];
        }
    }
}
