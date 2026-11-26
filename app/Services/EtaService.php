<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class EtaService
{
    /**
     * Group A default threshold: 12 hours.
     */
    public function getDelayThresholdHours(): float
    {
        $configured = SystemSetting::getValue('delay_threshold_hours');

        if ($configured !== null && is_numeric($configured) && (float) $configured > 0) {
            return (float) $configured;
        }

        return (float) config('nextrack.delay_threshold_hours', 12);
    }

    /**
     * Determine severity per PPT specification:
     * LOW: 0-6 hours | MEDIUM: >6-24 hours | HIGH: >24 hours
     */
    public function determineSeverity(float $delayHours): ?string
    {
        if ($delayHours <= 0) {
            return null;
        }

        $lowMax = (float) config('nextrack.severity_rules.low_max_hours', 6);
        $mediumMax = (float) config('nextrack.severity_rules.medium_max_hours', 24);

        if ($delayHours <= $lowMax) {
            return 'LOW';
        }

        if ($delayHours <= $mediumMax) {
            return 'MEDIUM';
        }

        return 'HIGH';
    }

    /**
     * Evaluate ETA / actual arrival against expected arrival in UTC.
     * Marks shipment as DELAYED when delay reaches or exceeds Group A threshold (12h).
     */
    public function evaluate(Shipment $shipment, ?CarbonInterface $etaOverride = null, ?string $reason = null): array
    {
        $threshold = $this->getDelayThresholdHours();
        $expectedArrival = Carbon::parse($shipment->expected_arrival, 'UTC');

        if ($etaOverride !== null) {
            $shipment->estimated_arrival = Carbon::parse($etaOverride, 'UTC');
        }

        $comparisonTarget = $shipment->actual_arrival
            ? Carbon::parse($shipment->actual_arrival, 'UTC')
            : ($shipment->estimated_arrival
                ? Carbon::parse($shipment->estimated_arrival, 'UTC')
                : $expectedArrival);

        $delayHours = 0.0;
        if ($comparisonTarget->greaterThan($expectedArrival)) {
            $delayHours = round($expectedArrival->diffInMinutes($comparisonTarget) / 60, 2);
        }

        $hasIndication = $delayHours > 0;
        $isDelayed = $delayHours >= $threshold;
        $severity = $this->determineSeverity($delayHours);

        $shipment->delay_hours = $delayHours;
        $shipment->is_delayed = $isDelayed;
        $shipment->delay_severity = $severity;

        if ($reason !== null && $reason !== '') {
            $shipment->delay_reason = $reason;
        } elseif (! $hasIndication) {
            $shipment->delay_reason = null;
        }

        return [
            'threshold_hours' => $threshold,
            'expected_arrival' => $expectedArrival,
            'compared_arrival' => $comparisonTarget,
            'delay_hours' => $delayHours,
            'has_delay_indication' => $hasIndication,
            'is_delayed' => $isDelayed,
            'severity' => $severity,
        ];
    }
}
