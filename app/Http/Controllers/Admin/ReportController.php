<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\KpiService;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(KpiService $kpiService): View
    {
        $dashboard = $kpiService->getDashboardData();

        $carrierPerformance = Carrier::query()
            ->with(['shipments' => fn ($q) => $q->select(['id', 'carrier_id', 'current_status', 'expected_arrival', 'actual_arrival', 'is_delayed'])])
            ->orderBy('name')
            ->get()
            ->map(function (Carrier $carrier) {
                $total = $carrier->shipments->count();
                $delivered = $carrier->shipments->where('current_status', Shipment::STATUS_DELIVERED);
                $deliveredCount = $delivered->count();
                $onTimeCount = $delivered->filter(fn (Shipment $s) => $s->actual_arrival && $s->actual_arrival->lessThanOrEqualTo($s->expected_arrival))->count();
                $delayedCount = $carrier->shipments->where('is_delayed', true)->count();

                return [
                    'name' => $carrier->name,
                    'code' => $carrier->code,
                    'total' => $total,
                    'delivered' => $deliveredCount,
                    'on_time' => $onTimeCount,
                    'delayed' => $delayedCount,
                    'on_time_rate' => $deliveredCount > 0 ? round(($onTimeCount / $deliveredCount) * 100, 1) : 0.0,
                ];
            });

        $customsHoldSummary = ShipmentException::query()
            ->with(['shipment.originLocation', 'shipment.destinationLocation'])
            ->where('exception_type', ShipmentException::TYPE_CUSTOMS_HOLD)
            ->latest('detected_at')
            ->get();

        return view('admin.reports.index', [
            'dashboard' => $dashboard,
            'carrierPerformance' => $carrierPerformance,
            'customsHoldSummary' => $customsHoldSummary,
        ]);
    }
}
