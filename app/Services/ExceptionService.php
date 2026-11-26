<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ExceptionService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly NotificationService $notificationService,
        private readonly AuditLogService $auditLogService
    ) {}

    public function reportException(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $detectedAt = Carbon::parse($data['detected_at'] ?? now('UTC'), 'UTC');
            $exceptionType = strtoupper($data['exception_type']);
            $severity = strtoupper($data['severity'] ?? 'MEDIUM');

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'exception_type' => $exceptionType,
                'severity' => $severity,
                'status' => ShipmentException::STATUS_OPEN,
                'location_name' => $data['location_name'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'detected_at' => $detectedAt,
                'reason' => $data['reason'],
                'reported_by' => $actor->id,
            ]);

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => $exceptionType,
                'event_time' => $detectedAt,
                'location_name' => $data['location_name'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'description' => "{$exceptionType} ({$severity}): {$data['reason']}",
                'is_exception' => true,
                'created_by' => $actor->id,
            ]);

            if (! empty($data['estimated_arrival'])) {
                $wasDelayed = $shipment->is_delayed;
                $eval = $this->etaService->evaluate(
                    $shipment,
                    Carbon::parse($data['estimated_arrival'], 'UTC'),
                    $data['reason']
                );
                $shipment->save();

                if (! $wasDelayed && $eval['is_delayed']) {
                    $this->notificationService->notifyShipmentStakeholders(
                        $shipment,
                        'DELAY_DETECTED',
                        "Delay Detected: {$shipment->shipment_number}",
                        "Shipment {$shipment->shipment_number} exceeded the {$eval['threshold_hours']}h Group A delay threshold ({$eval['delay_hours']}h)."
                    );
                }
            }

            $notifType = $exceptionType === ShipmentException::TYPE_CUSTOMS_HOLD
                ? 'CUSTOMS_HOLD'
                : 'EXCEPTION_REPORTED';

            $this->notificationService->notifyShipmentStakeholders(
                $shipment,
                $notifType,
                "{$exceptionType}: {$shipment->shipment_number}",
                "Exception {$exceptionType} ({$severity}) detected at {$data['location_name']}: {$data['reason']}"
            );

            $this->auditLogService->log(
                $actor,
                'EXCEPTION_REPORTED',
                'ShipmentException',
                $exception->id,
                "Reported {$exceptionType} ({$severity}) on {$shipment->shipment_number}.",
                [
                    'shipment_id' => $shipment->id,
                    'shipment_number' => $shipment->shipment_number,
                    'exception_type' => $exceptionType,
                    'severity' => $severity,
                ]
            );

            return $exception;
        });
    }

    public function updateException(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor) {
            $previousStatus = $exception->status;
            $newStatus = strtoupper($data['status'] ?? $previousStatus);

            $exception->status = $newStatus;
            if (isset($data['severity'])) {
                $exception->severity = strtoupper($data['severity']);
            }
            if (isset($data['resolution_notes'])) {
                $exception->resolution_notes = $data['resolution_notes'];
            }

            if ($newStatus === ShipmentException::STATUS_RESOLVED && $previousStatus !== ShipmentException::STATUS_RESOLVED) {
                $resolvedAt = Carbon::parse($data['resolved_at'] ?? now('UTC'), 'UTC');
                $exception->resolved_at = $resolvedAt;
                $exception->resolved_by = $actor->id;

                TrackingEvent::create([
                    'shipment_id' => $exception->shipment_id,
                    'event_type' => 'EXCEPTION_RESOLVED',
                    'event_time' => $resolvedAt,
                    'location_name' => $exception->location_name,
                    'latitude' => $exception->latitude,
                    'longitude' => $exception->longitude,
                    'description' => "Resolved {$exception->exception_type}: ".($exception->resolution_notes ?: 'Cleared by operations.'),
                    'is_exception' => false,
                    'created_by' => $actor->id,
                ]);

                $this->notificationService->notifyShipmentStakeholders(
                    $exception->shipment,
                    'EXCEPTION_RESOLVED',
                    "Exception Resolved: {$exception->shipment->shipment_number}",
                    "{$exception->exception_type} at {$exception->location_name} has been marked RESOLVED."
                );
            }

            $exception->save();

            $this->auditLogService->log(
                $actor,
                $newStatus === ShipmentException::STATUS_RESOLVED ? 'EXCEPTION_RESOLVED' : 'EXCEPTION_UPDATED',
                'ShipmentException',
                $exception->id,
                "Updated {$exception->exception_type} on {$exception->shipment->shipment_number} from {$previousStatus} to {$newStatus}."
            );

            return $exception->fresh(['shipment', 'reporter', 'resolver']);
        });
    }
}
