<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\TransitionShipmentStatusRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Shipment;
use App\Services\AuditLogService;
use App\Services\CurrencyService;
use App\Services\EtaService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly TrackingService $trackingService,
        private readonly CurrencyService $currencyService,
        private readonly EtaService $etaService,
        private readonly AuditLogService $auditLogService
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Shipment::class);

        $user = $request->user();
        $query = Shipment::query()
            ->with(['originLocation', 'destinationLocation', 'carrier', 'customer:id,name,email,company_name']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                    ->orWhere('cargo_type', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('current_status', $status);
        }
        if ($carrierId = $request->query('carrier_id')) {
            $query->where('carrier_id', $carrierId);
        }
        if ($request->has('delayed')) {
            $query->where('is_delayed', $request->boolean('delayed'));
        }

        $perPage = min(50, max(1, (int) $request->query('per_page', 15)));
        $shipments = $query->latest('created_at')->paginate($perPage);

        $shipments->getCollection()->transform(fn (Shipment $s) => $this->serializeShipment($s));

        return response()->json([
            'success' => true,
            'group' => 'A',
            'delay_threshold_hours' => $this->etaService->getDelayThresholdHours(),
            'data' => $shipments->items(),
            'meta' => [
                'current_page' => $shipments->currentPage(),
                'last_page' => $shipments->lastPage(),
                'per_page' => $shipments->perPage(),
                'total' => $shipments->total(),
            ],
        ], 200);
    }

    public function store(StoreShipmentRequest $request): JsonResponse
    {
        Gate::authorize('create', Shipment::class);

        $shipment = $this->shipmentService->createShipment($request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment created successfully.',
            'data' => $this->serializeShipment($shipment),
        ], 201);
    }

    public function show(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'originLocation',
            'destinationLocation',
            'carrier',
            'customer:id,name,email,company_name,country',
            'operator:id,name,email',
            'items',
            'trackingEvents',
            'exceptions',
        ]);

        return response()->json([
            'success' => true,
            'delay_threshold_hours' => $this->etaService->getDelayThresholdHours(),
            'data' => $this->serializeShipment($shipment, true),
        ], 200);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('update', $shipment);

        $validated = $request->validated();

        if (isset($validated['current_status']) && $validated['current_status'] !== $shipment->current_status) {
            $targetStatus = $validated['current_status'];
            unset($validated['current_status']);
            if (! empty($validated)) {
                $shipment = $this->shipmentService->updateShipment($shipment, $validated, $request->user());
            }
            $shipment = $this->shipmentService->transitionStatus($shipment, $targetStatus, $validated, $request->user());
        } else {
            $shipment = $this->shipmentService->updateShipment($shipment, $validated, $request->user());
        }

        return response()->json([
            'success' => true,
            'message' => 'Shipment updated successfully.',
            'data' => $this->serializeShipment($shipment),
        ], 200);
    }

    public function transitionStatus(TransitionShipmentStatusRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('update', $shipment);

        $validated = $request->validated();
        $updated = $this->shipmentService->transitionStatus($shipment, $validated['status'], $validated, $request->user());

        return response()->json([
            'success' => true,
            'message' => "Shipment transitioned to {$updated->current_status}.",
            'data' => $this->serializeShipment($updated, true),
        ], 200);
    }

    public function destroy(Request $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $id = $shipment->id;
        $shipment->delete();

        $this->auditLogService->log($request->user(), 'API_SHIPMENT_DELETED', 'Shipment', $id, "Deleted shipment {$number} via API.", [], $request);

        return response()->json([
            'success' => true,
            'message' => "Shipment {$number} deleted.",
        ], 200);
    }

    public function tracking(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $events = $shipment->trackingEvents()->with('creator:id,name,role')->get();

        return response()->json([
            'success' => true,
            'data' => [
                'shipment_number' => $shipment->shipment_number,
                'current_status' => $shipment->current_status,
                'is_delayed' => $shipment->is_delayed,
                'delay_hours' => $shipment->delay_hours,
                'delay_severity' => $shipment->delay_severity,
                'events' => $events,
            ],
        ], 200);
    }

    public function storeTracking(StoreTrackingEventRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('addTracking', $shipment);

        $event = $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Tracking event recorded.',
            'data' => $event,
        ], 201);
    }

    public function telemetry(Shipment $shipment, \App\Services\TelemetryService $telemetryService): JsonResponse
    {
        Gate::authorize('view', $shipment);

        $shipment->load(['originLocation', 'destinationLocation', 'carrier', 'trackingEvents', 'exceptions']);
        $telemetry = $telemetryService->getTelemetry($shipment);

        return response()->json([
            'success' => true,
            'data' => $telemetry,
        ]);
    }

    private function serializeShipment(Shipment $shipment, bool $withDetails = false): array
    {
        $payload = [
            'id' => $shipment->id,
            'shipment_number' => $shipment->shipment_number,
            'current_status' => $shipment->current_status,
            'cargo_type' => $shipment->cargo_type,
            'cargo_description' => $shipment->cargo_description,
            'weight' => $shipment->weight,
            'volume' => $shipment->volume,
            'cargo_value' => $shipment->cargo_value,
            'cargo_currency' => $shipment->cargo_currency,
            'cargo_value_formatted' => $this->currencyService->format($shipment->cargo_value, $shipment->cargo_currency),
            'shipping_cost' => $shipment->shipping_cost,
            'shipping_currency' => $shipment->shipping_currency,
            'shipping_cost_formatted' => $this->currencyService->format($shipment->shipping_cost, $shipment->shipping_currency),
            'expected_departure' => $shipment->expected_departure?->toIso8601String(),
            'expected_arrival' => $shipment->expected_arrival?->toIso8601String(),
            'estimated_arrival' => $shipment->estimated_arrival?->toIso8601String(),
            'actual_departure' => $shipment->actual_departure?->toIso8601String(),
            'actual_arrival' => $shipment->actual_arrival?->toIso8601String(),
            'is_delayed' => $shipment->is_delayed,
            'delay_hours' => $shipment->delay_hours,
            'delay_severity' => $shipment->delay_severity,
            'delay_reason' => $shipment->delay_reason,
            'is_on_time' => $shipment->isOnTime(),
            'carrier' => $shipment->carrier,
            'origin_location' => $shipment->originLocation,
            'destination_location' => $shipment->destinationLocation,
            'customer' => $shipment->customer,
        ];

        if ($withDetails) {
            $payload['items'] = $shipment->items;
            $payload['tracking_events'] = $shipment->trackingEvents;
            $payload['exceptions'] = $shipment->exceptions;
        }

        return $payload;
    }
}
