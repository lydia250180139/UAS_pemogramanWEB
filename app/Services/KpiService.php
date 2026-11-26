<?php

namespace App\Services;

use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Carbon\Carbon;

class KpiService
{
    public function __construct(
        private readonly EtaService $etaService
    ) {}

    public function getDashboardData(?User $viewer = null): array
    {
        $baseQuery = Shipment::query();
        $exceptionQuery = ShipmentException::query();

        if ($viewer && $viewer->isCustomer()) {
            $baseQuery->where('customer_id', $viewer->id);
            $exceptionQuery->whereHas('shipment', fn ($q) => $q->where('customer_id', $viewer->id));
        }

        $totalShipments = (clone $baseQuery)->count();
        $inTransit = (clone $baseQuery)->where('current_status', Shipment::STATUS_IN_TRANSIT)->count();
        $deliveredShipments = (clone $baseQuery)
            ->where('current_status', Shipment::STATUS_DELIVERED)
            ->get(['id', 'expected_arrival', 'actual_arrival', 'is_delayed']);

        $totalDelivered = $deliveredShipments->count();
        $onTimeDelivered = $deliveredShipments->filter(function (Shipment $s) {
            return $s->actual_arrival !== null && $s->actual_arrival->lessThanOrEqualTo($s->expected_arrival);
        })->count();

        $delayedCount = (clone $baseQuery)->where('is_delayed', true)->count();

        $customsHoldTotal = (clone $exceptionQuery)
            ->where('exception_type', ShipmentException::TYPE_CUSTOMS_HOLD)
            ->count();

        $customsHoldOpen = (clone $exceptionQuery)
            ->where('exception_type', ShipmentException::TYPE_CUSTOMS_HOLD)
            ->where('status', '!=', ShipmentException::STATUS_RESOLVED)
            ->count();

        $openExceptions = (clone $exceptionQuery)
            ->where('status', '!=', ShipmentException::STATUS_RESOLVED)
            ->count();

        // Group A Primary KPI Formula: (On-Time Delivered / Total Delivered) * 100
        $onTimeRate = $totalDelivered > 0
            ? round(($onTimeDelivered / $totalDelivered) * 100, 1)
            : 0.0;

        // Chart 1: Shipment by Status
        $statuses = config('nextrack.statuses', []);
        $byStatus = [];
        foreach ($statuses as $status) {
            $byStatus[$status] = (clone $baseQuery)->where('current_status', $status)->count();
        }

        // Chart 2: Shipment by Carrier
        $carriers = Carrier::query()->orderBy('name')->get(['id', 'name', 'code']);
        $byCarrier = [];
        foreach ($carriers as $carrier) {
            $count = (clone $baseQuery)->where('carrier_id', $carrier->id)->count();
            if ($count > 0 || ! ($viewer && $viewer->isCustomer())) {
                $byCarrier[$carrier->code] = $count;
            }
        }

        // Chart 3: On-Time vs Delayed (among DELIVERED shipments + active delayed overview)
        $deliveredDelayed = max(0, $totalDelivered - $onTimeDelivered);

        // Chart 4: Monthly Delivery Performance (last 6 months based on actual_arrival)
        $monthlyLabels = [];
        $monthlyOnTime = [];
        $monthlyDelayed = [];
        $monthlyRates = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthStart = Carbon::now('UTC')->subMonths($i)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();
            $monthlyLabels[] = $monthStart->format('M Y');

            $inMonth = $deliveredShipments->filter(function (Shipment $s) use ($monthStart, $monthEnd) {
                if (! $s->actual_arrival) {
                    return false;
                }
                return $s->actual_arrival->betweenIncluded($monthStart, $monthEnd);
            });

            $onTimeInMonth = $inMonth->filter(
                fn (Shipment $s) => $s->actual_arrival->lessThanOrEqualTo($s->expected_arrival)
            )->count();
            $delayedInMonth = max(0, $inMonth->count() - $onTimeInMonth);

            $monthlyOnTime[] = $onTimeInMonth;
            $monthlyDelayed[] = $delayedInMonth;
            $monthlyRates[] = $inMonth->count() > 0
                ? round(($onTimeInMonth / $inMonth->count()) * 100, 1)
                : 0.0;
        }

        // Chart 5: Exceptions by Type & Customs Hold breakdown
        $exceptionTypes = config('nextrack.exception_types', []);
        $exceptionsByType = [];
        foreach ($exceptionTypes as $type) {
            $exceptionsByType[$type] = (clone $exceptionQuery)->where('exception_type', $type)->count();
        }

        $customsHoldByStatus = [
            ShipmentException::STATUS_OPEN => (clone $exceptionQuery)
                ->where('exception_type', ShipmentException::TYPE_CUSTOMS_HOLD)
                ->where('status', ShipmentException::STATUS_OPEN)
                ->count(),
            ShipmentException::STATUS_INVESTIGATING => (clone $exceptionQuery)
                ->where('exception_type', ShipmentException::TYPE_CUSTOMS_HOLD)
                ->where('status', ShipmentException::STATUS_INVESTIGATING)
                ->count(),
            ShipmentException::STATUS_RESOLVED => (clone $exceptionQuery)
                ->where('exception_type', ShipmentException::TYPE_CUSTOMS_HOLD)
                ->where('status', ShipmentException::STATUS_RESOLVED)
                ->count(),
        ];

        return [
            'group' => 'A',
            'corridor' => config('nextrack.brand.corridor'),
            'delay_threshold_hours' => $this->etaService->getDelayThresholdHours(),
            'kpis' => [
                'total_shipments' => $totalShipments,
                'in_transit' => $inTransit,
                'delivered' => $totalDelivered,
                'delayed' => $delayedCount,
                'customs_hold_cases' => $customsHoldTotal,
                'customs_hold_open' => $customsHoldOpen,
                'open_exceptions' => $openExceptions,
                'on_time_delivered' => $onTimeDelivered,
                'delivered_delayed' => $deliveredDelayed,
                'on_time_delivery_rate' => $onTimeRate,
            ],
            'charts' => [
                'by_status' => $byStatus,
                'by_carrier' => $byCarrier,
                'on_time_vs_delayed' => [
                    'On-Time' => $onTimeDelivered,
                    'Delayed' => $deliveredDelayed,
                ],
                'monthly_performance' => [
                    'labels' => $monthlyLabels,
                    'on_time' => $monthlyOnTime,
                    'delayed' => $monthlyDelayed,
                    'rates' => $monthlyRates,
                ],
                'exceptions_by_type' => $exceptionsByType,
                'customs_hold_by_status' => $customsHoldByStatus,
            ],
        ];
    }
}
