<?php

namespace Tests\Unit;

use App\Services\CurrencyService;
use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CurrencyAndExternalApiTest extends TestCase
{
    public function test_country_currency_mapping_and_formatting_preserves_currency_codes(): void
    {
        $service = app(CurrencyService::class);

        $this->assertEquals('IDR', $service->defaultCurrencyForCountry('Indonesia'));
        $this->assertEquals('SGD', $service->defaultCurrencyForCountry('Singapore'));
        $this->assertEquals('MYR', $service->defaultCurrencyForCountry('Malaysia'));
        $this->assertEquals('THB', $service->defaultCurrencyForCountry('Thailand'));
        $this->assertEquals('EUR', $service->defaultCurrencyForCountry('Netherlands'));
        $this->assertEquals('EUR', $service->defaultCurrencyForCountry('Germany'));
        $this->assertEquals('GBP', $service->defaultCurrencyForCountry('United Kingdom'));
        $this->assertEquals('CHF', $service->defaultCurrencyForCountry('Switzerland'));

        $this->assertEquals('IDR 25.000.000', $service->format(25000000, 'IDR'));
        $this->assertEquals('SGD 8,500.00', $service->format(8500, 'SGD'));
        $this->assertEquals('EUR 250,00', $service->format(250, 'EUR'));
        $this->assertEquals('USD 620.00', $service->format(620, 'USD'));
    }

    public function test_currency_conversion_succeeds_with_valid_exchange_rate_api(): void
    {
        Http::fake([
            'api.frankfurter.app/*' => Http::response([
                'amount' => 250,
                'base' => 'EUR',
                'date' => '2026-11-26',
                'rates' => ['USD' => 270.00],
            ], 200),
        ]);

        $ok = app(CurrencyService::class)->convert(250, 'EUR', 'USD');

        $this->assertTrue($ok['converted']);
        $this->assertEquals('USD 270.00', $ok['converted_formatted']);
        $this->assertEquals('2026-11-26', $ok['updated_at']);
    }

    public function test_currency_conversion_falls_back_cleanly_when_api_fails(): void
    {
        Http::fake([
            '*' => Http::response([], 503),
        ]);

        $fail = app(CurrencyService::class)->convert(250, 'EUR', 'USD');

        $this->assertFalse($fail['converted']);
        $this->assertEquals('EUR 250,00', $fail['original_formatted']);
        $this->assertEquals('EUR 250,00', $fail['converted_formatted']);
    }

    public function test_geocoding_and_weather_services_parse_valid_responses(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                ['lat' => '51.9244201', 'lon' => '4.4777326', 'display_name' => 'Rotterdam, Netherlands'],
            ], 200),
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 11.4,
                    'weather_code' => 2,
                    'wind_speed_10m' => 19.5,
                    'time' => '2026-11-26T15:00',
                ],
            ], 200),
        ]);

        $geo = app(GeocodingService::class)->geocode('Rotterdam, Netherlands');
        $this->assertTrue($geo['ok']);
        $this->assertEquals(51.9244201, $geo['latitude']);

        $weather = app(WeatherService::class)->getConditions(51.9244, 4.4777, 'Rotterdam');
        $this->assertTrue($weather['ok']);
        $this->assertEquals(11.4, $weather['temperature_c']);
        $this->assertEquals('Partly Cloudy', $weather['condition']);
    }

    public function test_geocoding_and_weather_services_handle_http_errors_gracefully(): void
    {
        Http::fake([
            '*' => Http::response([], 500),
        ]);

        $geoFail = app(GeocodingService::class)->geocode('Invalid');
        $this->assertFalse($geoFail['ok']);

        $weatherFail = app(WeatherService::class)->getConditions(0, 0, 'Test');
        $this->assertFalse($weatherFail['ok']);
        $this->assertEquals('Unavailable', $weatherFail['condition']);
    }
}
