<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use Carbon\Carbon;

class TelemetryService
{
    /**
     * Get live GPS telemetry list for multiple shipments (Fleet Control Tower Map).
     */
    public function getFleetTelemetry(iterable $shipments, bool $public = false): array
    {
        $fleet = [];
        foreach ($shipments as $shipment) {
            if (! $shipment->originLocation || ! $shipment->destinationLocation) {
                continue;
            }
            $t = $this->getTelemetry($shipment);
            $t['id'] = $shipment->id;
            $t['detail_url'] = $public
                ? route('landing', ['tracking_number' => $shipment->shipment_number]).'#tracking-result'
                : route('shipments.show', $shipment);
            $fleet[] = $t;
        }

        return $fleet;
    }

    /**
     * Get complete live GPS telemetry data for a shipment.
     */
    public function getTelemetry(Shipment $shipment): array
    {
        $origin = $shipment->originLocation;
        $dest = $shipment->destinationLocation;

        $originLat = (float) ($origin?->latitude ?? 0);
        $originLng = (float) ($origin?->longitude ?? 0);
        $destLat = (float) ($dest?->latitude ?? 0);
        $destLng = (float) ($dest?->longitude ?? 0);

        $totalDistanceKm = $this->calculateDistanceKm($originLat, $originLng, $destLat, $destLng);

        $progressPercent = $this->calculateProgressPercent($shipment);
        $traveledDistanceKm = round($totalDistanceKm * ($progressPercent / 100), 1);
        $remainingDistanceKm = max(0, round($totalDistanceKm - $traveledDistanceKm, 1));

        // Determine current position
        $latestEventWithCoords = $shipment->trackingEvents
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->last();

        $activeCustomsHold = $shipment->exceptions
            ->where('exception_type', 'CUSTOMS_HOLD')
            ->where('status', '!=', 'RESOLVED')
            ->first();

        if ($shipment->isTerminal() || $progressPercent >= 100) {
            $currentLat = $destLat;
            $currentLng = $destLng;
            $currentLocationName = $dest?->name ?? 'Destination Port';
            $signalStatus = 'DELIVERED · DOCKED';
            $speedKnots = 0;
            $speedKmh = 0;
        } elseif ($activeCustomsHold) {
            $currentLat = (float) ($latestEventWithCoords?->latitude ?? $destLat);
            $currentLng = (float) ($latestEventWithCoords?->longitude ?? $destLng);
            $currentLocationName = $activeCustomsHold->location_name . ' (Customs Hold)';
            $signalStatus = 'CUSTOMS HOLD · ANCHORED';
            $speedKnots = 0;
            $speedKmh = 0;
        } elseif ($latestEventWithCoords && $progressPercent < 90) {
            $currentLat = (float) $latestEventWithCoords->latitude;
            $currentLng = (float) $latestEventWithCoords->longitude;
            $currentLocationName = $latestEventWithCoords->location_name;
            $signalStatus = 'LIVE GPS FIX · IN TRANSIT';
            $speedKnots = $this->estimateSpeed($shipment);
            $speedKmh = round($speedKnots * 1.852, 1);
        } else {
            // Interpolate position along great circle
            $interpolated = $this->interpolateGreatCircle($originLat, $originLng, $destLat, $destLng, $progressPercent / 100);
            $currentLat = $interpolated['lat'];
            $currentLng = $interpolated['lng'];
            $currentLocationName = $this->estimateSectorName($currentLat, $currentLng, $origin?->city, $dest?->city);
            $signalStatus = $progressPercent > 5 ? 'LIVE GPS SATELLITE FIX' : 'PRE-DEPARTURE CHECK';
            $speedKnots = $progressPercent > 5 ? $this->estimateSpeed($shipment) : 0;
            $speedKmh = round($speedKnots * 1.852, 1);
        }

        // Bearing / Heading to destination
        $heading = $this->calculateBearing($currentLat, $currentLng, $destLat, $destLng);
        $compassDir = $this->bearingToCompass($heading);

        // Generate smooth route arc points (30 steps)
        $routePoints = $this->generateGreatCircleArc($originLat, $originLng, $destLat, $destLng, 32);

        // Formatted coordinates string
        $formattedCoords = $this->formatCoordinates($currentLat, $currentLng);

        return [
            'shipment_number' => $shipment->shipment_number,
            'current_status' => $shipment->current_status,
            'is_delayed' => (bool) $shipment->is_delayed,
            'delay_hours' => (float) $shipment->delay_hours,
            'has_customs_hold' => (bool) $activeCustomsHold,
            'transport_mode' => $this->detectTransportMode($shipment),
            'progress_percent' => $progressPercent,
            'signal_status' => $signalStatus,
            'is_active' => ! $shipment->isTerminal(),
            'current_position' => [
                'latitude' => $currentLat,
                'longitude' => $currentLng,
                'location_name' => $currentLocationName,
                'formatted' => $formattedCoords,
                'last_ping_utc' => $shipment->latest_tracking_event?->event_time?->format('d M Y, H:i') . ' UTC' ?? now('UTC')->format('d M Y, H:i') . ' UTC',
            ],
            'navigation' => [
                'speed_knots' => $speedKnots,
                'speed_kmh' => $speedKmh,
                'heading_degrees' => $heading,
                'heading_compass' => $compassDir,
                'total_distance_km' => $totalDistanceKm,
                'total_distance_nm' => round($totalDistanceKm / 1.852),
                'traveled_km' => $traveledDistanceKm,
                'remaining_km' => $remainingDistanceKm,
            ],
            'origin' => [
                'name' => $origin?->name,
                'city' => $origin?->city,
                'country' => $origin?->country,
                'latitude' => $originLat,
                'longitude' => $originLng,
            ],
            'destination' => [
                'name' => $dest?->name,
                'city' => $dest?->city,
                'country' => $dest?->country,
                'latitude' => $destLat,
                'longitude' => $destLng,
            ],
            'route_arc' => $routePoints,
        ];
    }

    /**
     * Compute journey progress percentage (0 - 100).
     */
    public function calculateProgressPercent(Shipment $shipment): int
    {
        return match ($shipment->current_status) {
            Shipment::STATUS_DELIVERED => 100,
            Shipment::STATUS_IN_TRANSIT => $this->calculateTransitProgress($shipment),
            Shipment::STATUS_PICKED_UP => 30,
            Shipment::STATUS_BOOKED => 15,
            Shipment::STATUS_CREATED => 5,
            default => 50,
        };
    }

    private function calculateTransitProgress(Shipment $shipment): int
    {
        if ($shipment->expected_departure && ($shipment->estimated_arrival ?? $shipment->expected_arrival)) {
            $dep = $shipment->expected_departure;
            $arr = $shipment->estimated_arrival ?? $shipment->expected_arrival;
            $totalSecs = $dep->diffInSeconds($arr, false);

            if ($totalSecs > 0) {
                $nowSecs = $dep->diffInSeconds(now('UTC'), false);
                $pct = round(($nowSecs / $totalSecs) * 100);

                return (int) min(88, max(30, $pct));
            }
        }

        $eventsCount = $shipment->trackingEvents->count();
        if ($eventsCount >= 3) {
            return 75;
        } elseif ($eventsCount >= 2) {
            return 58;
        }

        return 45;
    }

    private function detectTransportMode(Shipment $shipment): string
    {
        $cargoType = strtoupper($shipment->cargo_type ?? '');
        $carrierName = strtoupper($shipment->carrier?->name ?? '');

        if (str_contains($cargoType, 'AIR') || str_contains($carrierName, 'AIR') || str_contains($carrierName, 'FLIGHT')) {
            return 'AIR';
        }

        return 'OCEAN';
    }

    private function estimateSpeed(Shipment $shipment): float
    {
        return $this->detectTransportMode($shipment) === 'AIR' ? 460.0 : 18.8;
    }

    /**
     * Haversine formula for distance in Kilometers.
     */
    public function calculateDistanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371; // km
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 1);
    }

    /**
     * Great Circle Interpolation between two points at fraction f (0.0 to 1.0).
     */
    public function interpolateGreatCircle(float $lat1, float $lng1, float $lat2, float $lng2, float $fraction): array
    {
        $fraction = max(0.0, min(1.0, $fraction));

        $phi1 = deg2rad($lat1);
        $lambda1 = deg2rad($lng1);
        $phi2 = deg2rad($lat2);
        $lambda2 = deg2rad($lng2);

        $delta = 2 * asin(sqrt(
            pow(sin(($phi1 - $phi2) / 2), 2) +
            cos($phi1) * cos($phi2) * pow(sin(($lambda1 - $lambda2) / 2), 2)
        ));

        if ($delta == 0) {
            return ['lat' => $lat1, 'lng' => $lng1];
        }

        $a = sin((1 - $fraction) * $delta) / sin($delta);
        $b = sin($fraction * $delta) / sin($delta);

        $x = $a * cos($phi1) * cos($lambda1) + $b * cos($phi2) * cos($lambda2);
        $y = $a * cos($phi1) * sin($lambda1) + $b * cos($phi2) * sin($lambda2);
        $z = $a * sin($phi1) + $b * sin($phi2);

        $phi = atan2($z, sqrt($x * $x + $y * $y));
        $lambda = atan2($y, $x);

        return [
            'lat' => round(rad2deg($phi), 5),
            'lng' => round(rad2deg($lambda), 5),
        ];
    }

    /**
     * Generate an array of [lat, lng] points forming a curved Great Circle arc.
     */
    public function generateGreatCircleArc(float $lat1, float $lng1, float $lat2, float $lng2, int $steps = 30): array
    {
        $points = [];
        for ($i = 0; $i <= $steps; $i++) {
            $f = $i / $steps;
            $pt = $this->interpolateGreatCircle($lat1, $lng1, $lat2, $lng2, $f);
            $points[] = [$pt['lat'], $pt['lng']];
        }

        return $points;
    }

    /**
     * Initial Bearing from point 1 to point 2 (0-360 degrees).
     */
    public function calculateBearing(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $dLambda = deg2rad($lng2 - $lng1);

        $y = sin($dLambda) * cos($phi2);
        $x = cos($phi1) * sin($phi2) - sin($phi1) * cos($phi2) * cos($dLambda);

        $theta = atan2($y, $x);
        $bearing = (rad2deg($theta) + 360) % 360;

        return (int) round($bearing);
    }

    public function bearingToCompass(int $bearing): string
    {
        $sectors = ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW'];
        $index = (int) round(($bearing % 360) / 22.5);

        return $sectors[$index % 16];
    }

    public function formatCoordinates(float $lat, float $lng): string
    {
        $latDir = $lat >= 0 ? 'N' : 'S';
        $lngDir = $lng >= 0 ? 'E' : 'W';

        $latDeg = floor(abs($lat));
        $latMin = round((abs($lat) - $latDeg) * 60, 2);

        $lngDeg = floor(abs($lng));
        $lngMin = round((abs($lng) - $lngDeg) * 60, 2);

        return sprintf('%02d°%05.2f\' %s, %03d°%05.2f\' %s', $latDeg, $latMin, $latDir, $lngDeg, $lngMin, $lngDir);
    }

    /**
     * Human-readable sector estimation along Southeast Asia -> Europe corridor.
     */
    private function estimateSectorName(float $lat, float $lng, ?string $originCity, ?string $destCity): string
    {
        if ($lng > 90) {
            return "Strait of Malacca / Andaman Sea ($originCity Sector)";
        } elseif ($lng > 70) {
            return 'Central Indian Ocean Maritime Corridor';
        } elseif ($lng > 50) {
            return 'Arabian Sea / Gulf of Aden Approach';
        } elseif ($lng > 35) {
            return 'Red Sea / Bab-el-Mandeb Strait';
        } elseif ($lng > 25) {
            return 'Suez Canal / Eastern Mediterranean';
        } elseif ($lng > 10) {
            return 'Central Mediterranean Corridor';
        } elseif ($lng > -5) {
            return 'Western Europe Continental Approach';
        } else {
            return "$destCity Maritime Channel";
        }
    }
}
