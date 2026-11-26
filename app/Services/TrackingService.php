<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly NotificationService $notificationService,
        private readonly AuditLogService $auditLogService
    ) {}

    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $eventTime = Carbon::parse($data['event_time'] ?? now('UTC'), 'UTC');

            $latestEvent = $shipment->trackingEvents()
                ->reorder('event_time', 'desc')
                ->orderByDesc('id')
                ->first();

            if ($latestEvent && $eventTime->lessThan($latestEvent->event_time)) {
                throw ValidationException::withMessages([
                    'event_time' => 'Tracking event timestamp must be chronologically on or after the latest recorded event ('
                        .$latestEvent->event_time->toIso8601String().').',
                ]);
            }

            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => $data['event_type'],
                'event_time' => $eventTime,
                'location_name' => $data['location_name'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'description' => $data['description'],
                'is_exception' => (bool) ($data['is_exception'] ?? false),
                'created_by' => $actor->id,
            ]);

            if (! empty($data['estimated_arrival'])) {
                $wasDelayed = $shipment->is_delayed;
                $eval = $this->etaService->evaluate(
                    $shipment,
                    Carbon::parse($data['estimated_arrival'], 'UTC'),
                    $data['delay_reason'] ?? $data['description']
                );
                $shipment->save();

                if (! $wasDelayed && $eval['is_delayed']) {
                    $this->notificationService->notifyShipmentStakeholders(
                        $shipment,
                        'DELAY_DETECTED',
                        "Delay Detected: {$shipment->shipment_number}",
                        "Shipment {$shipment->shipment_number} exceeded the {$eval['threshold_hours']}h Group A threshold ({$eval['delay_hours']}h delay)."
                    );
                }
            }

            $this->auditLogService->log(
                $actor,
                'TRACKING_EVENT_ADDED',
                'TrackingEvent',
                $event->id,
                "Added {$event->event_type} event at {$event->location_name} for {$shipment->shipment_number}.",
                [
                    'shipment_id' => $shipment->id,
                    'shipment_number' => $shipment->shipment_number,
                    'event_type' => $event->event_type,
                ]
            );

            return $event;
        });
    }
}
