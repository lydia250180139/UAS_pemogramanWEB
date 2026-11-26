<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CurrencyService;
use App\Services\GeocodingService;
use App\Services\KpiService;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExternalIntegrationController extends Controller
{
    public function geocode(Request $request, GeocodingService $geocodingService): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $result = $geocodingService->geocode($validated['query']);

        return response()->json([
            'success' => $result['ok'],
            'data' => $result,
        ], $result['ok'] ? 200 : 502);
    }

    public function weather(Request $request, WeatherService $weatherService): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $result = $weatherService->getConditions(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            $validated['city'] ?? 'Selected Location'
        );

        return response()->json([
            'success' => $result['ok'],
            'data' => $result,
        ], 200);
    }

    public function exchangeRate(Request $request, CurrencyService $currencyService): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'from' => ['required', 'string', 'size:3'],
            'to' => ['required', 'string', 'size:3'],
        ]);

        $result = $currencyService->convert(
            (float) $validated['amount'],
            $validated['from'],
            $validated['to']
        );

        return response()->json([
            'success' => $result['converted'],
            'data' => $result,
        ], 200);
    }

    public function kpis(Request $request, KpiService $kpiService): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $kpiService->getDashboardData($request->user()),
        ], 200);
    }
}
