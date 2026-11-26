<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly NotificationService $notificationService,
        private readonly AuditLogService $auditLogService
    ) {}

    public function generateShipmentNumber(): string
    {
        $prefix = 'NXT-'.now('UTC')->format('Ym').'-';
        $latest = Shipment::query()
            ->where('shipment_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('shipment_number');

        $nextSequence = 1;
        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $nextSequence = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
            $exists = Shipment::query()->where('shipment_number', $candidate)->exists();
            $nextSequence++;
        } while ($exists);

        return $candidate;
    }

    public function createShipment(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $expectedDeparture = Carbon::parse($data['expected_departure'], 'UTC');
            $expectedArrival = Carbon::parse($data['expected_arrival'], 'UTC');
            $estimatedArrival = ! empty($data['estimated_arrival'])
                ? Carbon::parse($data['estimated_arrival'], 'UTC')
                : $expectedArrival->copy();

            $shipment = new Shipment([
                'shipment_number' => $this->generateShipmentNumber(),
                'customer_id' => $data['customer_id'],
                'operator_id' => $data['operator_id'] ?? ($actor->isOperator() ? $actor->id : null),
                'carrier_id' => $data['carrier_id'],
                'origin_location_id' => $data['origin_location_id'],
                'destination_location_id' => $data['destination_location_id'],
                'cargo_type' => $data['cargo_type'],
                'cargo_description' => $data['cargo_description'],
                'weight' => $data['weight'],
                'volume' => $data['volume'],
                'cargo_value' => $data['cargo_value'],
                'cargo_currency' => strtoupper($data['cargo_currency']),
                'shipping_cost' => $data['shipping_cost'],
                'shipping_currency' => strtoupper($data['shipping_currency']),
                'expected_departure' => $expectedDeparture,
                'expected_arrival' => $expectedArrival,
                'estimated_arrival' => $estimatedArrival,
                'current_status' => Shipment::STATUS_CREATED,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->etaService->evaluate($shipment, $estimatedArrival, $data['delay_reason'] ?? null);
            $shipment->save();

            if (! empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    ShipmentItem::create([
                        'shipment_id' => $shipment->id,
                        'item_name' => $item['item_name'],
                        'sku' => $item['sku'] ?? null,
                        'hs_code' => $item['hs_code'] ?? null,
                        'quantity' => $item['quantity'] ?? 1,
                        'unit_weight' => $item['unit_weight'] ?? 0,
                        'declared_value' => $item['declared_value'] ?? 0,
                        'currency_code' => strtoupper($item['currency_code'] ?? $shipment->cargo_currency),
                    ]);
                }
            }

            $origin = Location::find($shipment->origin_location_id);

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => Shipment::STATUS_CREATED,
                'event_time' => now('UTC'),
                'location_name' => $origin ? "{$origin->city}, {$origin->country}" : 'Origin Hub',
                'latitude' => $origin?->latitude,
                'longitude' => $origin?->longitude,
                'description' => 'Shipment order created and awaiting carrier booking.',
                'is_exception' => false,
                'created_by' => $actor->id,
            ]);

            $this->notificationService->notifyShipmentStakeholders(
                $shipment,
                'SHIPMENT_CREATED',
                "Shipment Created: {$shipment->shipment_number}",
                "New shipment {$shipment->shipment_number} has been registered."
            );

            $this->auditLogService->log(
                $actor,
                'SHIPMENT_CREATED',
                'Shipment',
                $shipment->id,
                "Created shipment {$shipment->shipment_number}.",
                [
                    'shipment_number' => $shipment->shipment_number,
                    'cargo_currency' => $shipment->cargo_currency,
                    'shipping_currency' => $shipment->shipping_currency,
                ]
            );

            return $shipment->fresh(['originLocation', 'destinationLocation', 'carrier', 'customer', 'operator', 'items', 'trackingEvents']);
        });
    }

    public function updateShipment(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            if (isset($data['current_status']) && $data['current_status'] !== $shipment->current_status) {
                throw ValidationException::withMessages([
                    'current_status' => 'Status must be updated through the lifecycle transition action.',
                ]);
            }

            $updatable = [
                'customer_id',
                'operator_id',
                'carrier_id',
                'origin_location_id',
                'destination_location_id',
                'cargo_type',
                'cargo_description',
                'weight',
                'volume',
                'cargo_value',
                'shipping_cost',
                'notes',
            ];

            foreach ($updatable as $field) {
                if (array_key_exists($field, $data)) {
                    $shipment->{$field} = $data[$field];
                }
            }

            if (! empty($data['cargo_currency'])) {
                $shipment->cargo_currency = strtoupper($data['cargo_currency']);
            }
            if (! empty($data['shipping_currency'])) {
                $shipment->shipping_currency = strtoupper($data['shipping_currency']);
            }
            if (! empty($data['expected_departure'])) {
                $shipment->expected_departure = Carbon::parse($data['expected_departure'], 'UTC');
            }
            if (! empty($data['expected_arrival'])) {
                $shipment->expected_arrival = Carbon::parse($data['expected_arrival'], 'UTC');
            }
            if (! empty($data['estimated_arrival'])) {
                $shipment->estimated_arrival = Carbon::parse($data['estimated_arrival'], 'UTC');
            }

            $wasDelayed = $shipment->is_delayed;
            $eval = $this->etaService->evaluate(
                $shipment,
                $shipment->estimated_arrival,
                $data['delay_reason'] ?? $shipment->delay_reason
            );
            $shipment->save();

            if (! $wasDelayed && $eval['is_delayed']) {
                $this->notificationService->notifyShipmentStakeholders(
                    $shipment,
                    'DELAY_DETECTED',
                    "Delay Detected: {$shipment->shipment_number}",
                    "Shipment {$shipment->shipment_number} is delayed by {$eval['delay_hours']} hours (threshold {$eval['threshold_hours']}h)."
                );
            }

            $this->auditLogService->log(
                $actor,
                'SHIPMENT_UPDATED',
                'Shipment',
                $shipment->id,
                "Updated shipment {$shipment->shipment_number}."
            );

            return $shipment->fresh(['originLocation', 'destinationLocation', 'carrier', 'customer', 'operator', 'items']);
        });
    }

    public function transitionStatus(Shipment $shipment, string $targetStatus, array $context, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $targetStatus, $context, $actor) {
            $targetStatus = strtoupper(trim($targetStatus));
            $currentStatus = $shipment->current_status;

            if ($shipment->isTerminal()) {
                throw ValidationException::withMessages([
                    'status' => "Shipment {$shipment->shipment_number} is already {$currentStatus}, which is a terminal status and cannot be changed.",
                ]);
            }

            $allowedTransitions = config('nextrack.status_transitions', []);
            $allowedNext = $allowedTransitions[$currentStatus] ?? [];

            if (! in_array($targetStatus, $allowedNext, true)) {
                $expectedNext = empty($allowedNext) ? 'none' : implode(', ', $allowedNext);
                throw ValidationException::withMessages([
                    'status' => "Invalid status transition from {$currentStatus} to {$targetStatus}. Allowed next status: {$expectedNext}.",
                ]);
            }

            $eventTime = Carbon::parse($context['event_time'] ?? now('UTC'), 'UTC');
            $latestEvent = $shipment->trackingEvents()->reorder('event_time', 'desc')->orderByDesc('id')->first();
            if ($latestEvent && $eventTime->lessThan($latestEvent->event_time)) {
                throw ValidationException::withMessages([
                    'event_time' => 'Status change timestamp cannot be earlier than the latest recorded tracking event.',
                ]);
            }

            $shipment->current_status = $targetStatus;

            if ($targetStatus === Shipment::STATUS_IN_TRANSIT && $shipment->actual_departure === null) {
                $shipment->actual_departure = $eventTime;
            }

            if ($targetStatus === Shipment::STATUS_DELIVERED) {
                $shipment->actual_arrival = $eventTime;
                $shipment->estimated_arrival = $eventTime;
            }

            $wasDelayed = $shipment->is_delayed;
            $eval = $this->etaService->evaluate(
                $shipment,
                ! empty($context['estimated_arrival']) ? Carbon::parse($context['estimated_arrival'], 'UTC') : null,
                $context['delay_reason'] ?? $shipment->delay_reason
            );

            $shipment->save();

            $locationName = $context['location_name'] ?? null;
            $latitude = $context['latitude'] ?? null;
            $longitude = $context['longitude'] ?? null;

            if (! $locationName) {
                $loc = $targetStatus === Shipment::STATUS_DELIVERED
                    ? $shipment->destinationLocation
                    : $shipment->originLocation;
                $locationName = $loc ? "{$loc->name}, {$loc->city}" : 'Transit Corridor';
                $latitude = $latitude ?? $loc?->latitude;
                $longitude = $longitude ?? $loc?->longitude;
            }

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => $targetStatus,
                'event_time' => $eventTime,
                'location_name' => $locationName,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'description' => $context['description'] ?? "Shipment status transitioned from {$currentStatus} to {$targetStatus}.",
                'is_exception' => false,
                'created_by' => $actor->id,
            ]);

            $this->notificationService->notifyShipmentStakeholders(
                $shipment,
                'STATUS_UPDATED',
                "Status Updated: {$shipment->shipment_number} ({$targetStatus})",
                "Shipment {$shipment->shipment_number} progressed from {$currentStatus} to {$targetStatus} at {$locationName}."
            );

            if (! $wasDelayed && $eval['is_delayed']) {
                $this->notificationService->notifyShipmentStakeholders(
                    $shipment,
                    'DELAY_DETECTED',
                    "Delay Detected: {$shipment->shipment_number}",
                    "Shipment {$shipment->shipment_number} is delayed by {$eval['delay_hours']}h (exceeds Group A {$eval['threshold_hours']}h threshold)."
                );
            }

            $this->auditLogService->log(
                $actor,
                'SHIPMENT_STATUS_CHANGED',
                'Shipment',
                $shipment->id,
                "Transitioned {$shipment->shipment_number} from {$currentStatus} to {$targetStatus}.",
                [
                    'from' => $currentStatus,
                    'to' => $targetStatus,
                    'location_name' => $locationName,
                ]
            );

            return $shipment->fresh(['trackingEvents', 'originLocation', 'destinationLocation']);
        });
    }
}
