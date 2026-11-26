<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\KpiService;
use App\Services\TelemetryService;
use Illuminate\Http\Request;

class LandingController extends Controller
{
    public function index(Request $request, KpiService $kpiService, TelemetryService $telemetryService)
    {
        $stats = $kpiService->getDashboardData();
        $carrierCount = Carrier::where('status', 'ACTIVE')->count();
        $locationCount = Location::count();

        $trackingQuery = trim((string) $request->query('tracking_number', ''));
        $trackedShipment = null;
        $telemetry = null;
        $trackingNotFound = false;

        if ($trackingQuery !== '') {
            $trackedShipment = Shipment::query()
                ->with([
                    'originLocation:id,name,city,country,country_code,latitude,longitude',
                    'destinationLocation:id,name,city,country,country_code,latitude,longitude',
                    'carrier:id,name,code',
                    'trackingEvents:id,shipment_id,event_type,event_time,location_name,latitude,longitude,description,is_exception',
                    'exceptions:id,shipment_id,exception_type,severity,status,location_name,detected_at,resolved_at',
                ])
                ->where('shipment_number', $trackingQuery)
                ->first();

            if (! $trackedShipment) {
                $trackingNotFound = true;
            } else {
                $telemetry = $telemetryService->getTelemetry($trackedShipment);
            }
        }

        $fleetShipments = Shipment::query()
            ->with(['originLocation', 'destinationLocation', 'carrier', 'trackingEvents', 'exceptions'])
            ->latest('updated_at')
            ->take(8)
            ->get();
        $fleetTelemetry = $telemetryService->getFleetTelemetry($fleetShipments, true);

        return view('landing', [
            'stats' => $stats,
            'carrierCount' => $carrierCount,
            'locationCount' => $locationCount,
            'trackingQuery' => $trackingQuery,
            'trackedShipment' => $trackedShipment,
            'telemetry' => $telemetry,
            'fleetTelemetry' => $fleetTelemetry,
            'trackingNotFound' => $trackingNotFound,
        ]);
    }
}
