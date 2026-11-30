<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\CurrencyService;
use App\Services\KpiService;
use App\Services\TelemetryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, KpiService $kpiService, CurrencyService $currencyService, TelemetryService $telemetryService): View
    {
        $user = $request->user();
        $dashboard = $kpiService->getDashboardData($user);

        $shipmentsQuery = Shipment::query()
            ->with(['customer', 'carrier', 'originLocation', 'destinationLocation', 'trackingEvents', 'exceptions'])
            ->latest('updated_at');

        if ($user->isCustomer()) {
            $shipmentsQuery->where('customer_id', $user->id);
        } elseif ($user->isOperator()) {
            $shipmentsQuery->where(function ($q) use ($user) {
                $q->where('operator_id', $user->id)->orWhereNull('operator_id');
            });
        }

        $recentShipments = $shipmentsQuery->take(6)->get();
        $fleetTelemetry = $telemetryService->getFleetTelemetry($recentShipments);

        $activeCustomsHolds = ShipmentException::query()
            ->with(['shipment.originLocation', 'shipment.destinationLocation'])
            ->where('exception_type', ShipmentException::TYPE_CUSTOMS_HOLD)
            ->where('status', '!=', ShipmentException::STATUS_RESOLVED)
            ->when($user->isCustomer(), function ($q) use ($user) {
                $q->whereHas('shipment', fn ($sq) => $sq->where('customer_id', $user->id));
            })
            ->latest('detected_at')
            ->take(5)
            ->get();

        $notifications = Notification::query()
            ->where('user_id', $user->id)
            ->latest()
            ->take(6)
            ->get();

        $costBaseQuery = Shipment::query()
            ->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id));

        $costSummary = [
            'cargo_by_currency' => (clone $costBaseQuery)
                ->select('cargo_currency as currency', DB::raw('SUM(cargo_value) as total_amount'), DB::raw('COUNT(*) as shipment_count'))
                ->groupBy('cargo_currency')
                ->orderBy('cargo_currency')
                ->get(),
            'shipping_by_currency' => (clone $costBaseQuery)
                ->select('shipping_currency as currency', DB::raw('SUM(shipping_cost) as total_amount'), DB::raw('COUNT(*) as shipment_count'))
                ->groupBy('shipping_currency')
                ->orderBy('shipping_currency')
                ->get(),
        ];

        if ($user->isAdmin()) {
            return view('dashboard.admin', [
                'dashboard' => $dashboard,
                'recentShipments' => $recentShipments,
                'fleetTelemetry' => $fleetTelemetry,
                'activeCustomsHolds' => $activeCustomsHolds,
                'notifications' => $notifications,
                'costSummary' => $costSummary,
                'currencyService' => $currencyService,
                'userCount' => User::count(),
                'carrierCount' => Carrier::count(),
                'locationCount' => Location::count(),
                'recentAuditLogs' => AuditLog::with('user')->latest()->take(6)->get(),
            ]);
        }

        if ($user->isOperator()) {
            return view('dashboard.operator', [
                'dashboard' => $dashboard,
                'recentShipments' => $recentShipments,
                'fleetTelemetry' => $fleetTelemetry,
                'activeCustomsHolds' => $activeCustomsHolds,
                'notifications' => $notifications,
                'costSummary' => $costSummary,
                'currencyService' => $currencyService,
                'pendingTransitionCount' => Shipment::whereIn('current_status', [
                    Shipment::STATUS_CREATED,
                    Shipment::STATUS_BOOKED,
                    Shipment::STATUS_PICKED_UP,
                ])->count(),
            ]);
        }

        return view('dashboard.customer', [
            'dashboard' => $dashboard,
            'recentShipments' => $recentShipments,
            'fleetTelemetry' => $fleetTelemetry,
            'activeCustomsHolds' => $activeCustomsHolds,
            'notifications' => $notifications,
            'costSummary' => $costSummary,
            'currencyService' => $currencyService,
        ]);
    }
}
