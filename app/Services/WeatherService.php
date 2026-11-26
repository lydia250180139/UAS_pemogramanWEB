<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class WeatherService
{
    public function getConditions(float $latitude, float $longitude, string $city = 'Port Location'): array
    {
        $provider = config('nextrack.external_apis.weather.provider', 'open_meteo');
        $timeout = (int) config('nextrack.external_apis.weather.timeout', 8);

        if ($provider === 'openweathermap' && ! empty(config('nextrack.external_apis.weather.openweather_key'))) {
            return $this->fetchOpenWeatherMap($latitude, $longitude, $city, $timeout);
        }

        return $this->fetchOpenMeteo($latitude, $longitude, $city, $timeout);
    }

    private function fetchOpenMeteo(float $latitude, float $longitude, string $city, int $timeout): array
    {
        $url = config('nextrack.external_apis.weather.url');

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->get($url, [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'temperature_2m,weather_code,wind_speed_10m',
                ]);

            if (! $response->successful()) {
                return $this->unavailable($city, 'Weather provider returned HTTP '.$response->status());
            }

            $payload = $response->json();
            $current = $payload['current'] ?? null;

            if (! is_array($current) || ! isset($current['temperature_2m'])) {
                return $this->unavailable($city, 'Weather response contained no current observations.');
            }

            return [
                'ok' => true,
                'city' => $city,
                'temperature_c' => round((float) $current['temperature_2m'], 1),
                'wind_speed_kmh' => isset($current['wind_speed_10m']) ? round((float) $current['wind_speed_10m'], 1) : null,
                'condition' => $this->mapWmoCode((int) ($current['weather_code'] ?? 0)),
                'observed_at' => $current['time'] ?? now('UTC')->toIso8601String(),
                'source' => 'Open-Meteo',
                'disclaimer' => 'Informational destination conditions only; not used as automated delay prediction.',
                'error' => null,
            ];
        } catch (Throwable $e) {
            return $this->unavailable($city, 'Weather API connection failed or timed out.');
        }
    }

    private function fetchOpenWeatherMap(float $latitude, float $longitude, string $city, int $timeout): array
    {
        $url = config('nextrack.external_apis.weather.openweather_url');
        $apiKey = config('nextrack.external_apis.weather.openweather_key');

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->get($url, [
                    'lat' => $latitude,
                    'lon' => $longitude,
                    'appid' => $apiKey,
                    'units' => 'metric',
                ]);

            if (! $response->successful()) {
                return $this->unavailable($city, 'OpenWeatherMap returned HTTP '.$response->status());
            }

            $payload = $response->json();
            if (empty($payload['main']['temp'])) {
                return $this->unavailable($city, 'OpenWeatherMap returned an empty weather payload.');
            }

            return [
                'ok' => true,
                'city' => $payload['name'] ?? $city,
                'temperature_c' => round((float) $payload['main']['temp'], 1),
                'wind_speed_kmh' => isset($payload['wind']['speed']) ? round((float) $payload['wind']['speed'] * 3.6, 1) : null,
                'condition' => ucfirst($payload['weather'][0]['description'] ?? 'Clear'),
                'observed_at' => now('UTC')->toIso8601String(),
                'source' => 'OpenWeatherMap',
                'disclaimer' => 'Informational destination conditions only; not used as automated delay prediction.',
                'error' => null,
            ];
        } catch (Throwable $e) {
            return $this->unavailable($city, 'Weather API connection failed or timed out.');
        }
    }

    private function unavailable(string $city, string $error): array
    {
        return [
            'ok' => false,
            'city' => $city,
            'temperature_c' => null,
            'wind_speed_kmh' => null,
            'condition' => 'Unavailable',
            'observed_at' => null,
            'source' => 'fallback',
            'disclaimer' => 'Informational destination conditions only.',
            'error' => $error,
        ];
    }

    private function mapWmoCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear Sky',
            in_array($code, [1, 2, 3], true) => 'Partly Cloudy',
            in_array($code, [45, 48], true) => 'Fog / Low Visibility',
            in_array($code, [51, 53, 55, 61, 63, 65], true) => 'Rain',
            in_array($code, [71, 73, 75], true) => 'Snow',
            in_array($code, [80, 81, 82], true) => 'Rain Showers',
            $code >= 95 => 'Thunderstorm',
            default => 'Variable Conditions',
        };
    }
}
