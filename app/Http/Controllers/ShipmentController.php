<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\TransitionShipmentStatusRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\CurrencyService;
use App\Services\EtaService;
use App\Services\ExceptionService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use App\Services\WeatherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly TrackingService $trackingService,
        private readonly ExceptionService $exceptionService,
        private readonly CurrencyService $currencyService,
        private readonly EtaService $etaService,
        private readonly AuditLogService $auditLogService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Shipment::class);

        $user = $request->user();
        $query = Shipment::query()
            ->with(['customer', 'operator', 'carrier', 'originLocation', 'destinationLocation']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        } elseif ($user->isOperator() && $request->boolean('assigned_only')) {
            $query->where('operator_id', $user->id);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                    ->orWhere('cargo_type', 'like', "%{$search}%")
                    ->orWhere('cargo_description', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('current_status', $status);
        }
        if ($carrierId = $request->query('carrier_id')) {
            $query->where('carrier_id', $carrierId);
        }
        if ($originId = $request->query('origin_location_id')) {
            $query->where('origin_location_id', $originId);
        }
        if ($destinationId = $request->query('destination_location_id')) {
            $query->where('destination_location_id', $destinationId);
        }
        if ($request->query('delayed') === '1') {
            $query->where('is_delayed', true);
        } elseif ($request->query('delayed') === '0') {
            $query->where('is_delayed', false);
        }
        if ($dateFrom = $request->query('date_from')) {
            $query->whereDate('expected_arrival', '>=', $dateFrom);
        }
        if ($dateTo = $request->query('date_to')) {
            $query->whereDate('expected_arrival', '<=', $dateTo);
        }

        $allowedSorts = ['shipment_number', 'expected_arrival', 'delay_hours', 'current_status', 'created_at'];
        $sortBy = in_array($request->query('sort'), $allowedSorts, true) ? $request->query('sort') : 'created_at';
        $sortDir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $shipments = $query->orderBy($sortBy, $sortDir)->paginate(10)->withQueryString();

        return view('shipments.index', [
            'shipments' => $shipments,
            'carriers' => Carrier::orderBy('name')->get(),
            'locations' => Location::orderBy('city')->get(),
            'statuses' => config('nextrack.statuses', []),
            'currencyService' => $this->currencyService,
            'thresholdHours' => $this->etaService->getDelayThresholdHours(),
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Shipment::class);

        return view('shipments.create', [
            'customers' => User::where('role', User::ROLE_CUSTOMER)->where('is_active', true)->orderBy('name')->get(),
            'operators' => User::whereIn('role', [User::ROLE_OPERATOR, User::ROLE_ADMIN])->where('is_active', true)->orderBy('name')->get(),
            'carriers' => Carrier::where('status', 'ACTIVE')->orderBy('name')->get(),
            'locations' => Location::orderBy('region')->orderBy('city')->get(),
            'currencies' => $this->currencyService->supportedCurrencies(),
            'countryCurrencies' => config('nextrack.country_currencies', []),
        ]);
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        Gate::authorize('create', Shipment::class);

        $shipment = $this->shipmentService->createShipment($request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->shipment_number} created successfully.");
    }

    public function show(Request $request, Shipment $shipment, WeatherService $weatherService, \App\Services\TelemetryService $telemetryService): View
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'operator',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents.creator',
            'exceptions.reporter',
            'exceptions.resolver',
        ]);

        $dest = $shipment->destinationLocation;
        $weather = $dest
            ? $weatherService->getConditions((float) $dest->latitude, (float) $dest->longitude, "{$dest->city}, {$dest->country}")
            : null;

        $telemetry = $telemetryService->getTelemetry($shipment);

        $convertTo = $request->query('convert_to');
        $convertedShipping = null;
        if ($convertTo && $this->currencyService->isSupported($convertTo)) {
            $convertedShipping = $this->currencyService->convert(
                (float) $shipment->shipping_cost,
                $shipment->shipping_currency,
                $convertTo
            );
        }

        $nextStatuses = config('nextrack.status_transitions', [])[$shipment->current_status] ?? [];

        return view('shipments.show', [
            'shipment' => $shipment,
            'currencyService' => $this->currencyService,
            'thresholdHours' => $this->etaService->getDelayThresholdHours(),
            'weather' => $weather,
            'telemetry' => $telemetry,
            'convertedShipping' => $convertedShipping,
            'convertTo' => $convertTo,
            'nextStatuses' => $nextStatuses,
            'exceptionTypes' => config('nextrack.exception_types', []),
            'severities' => config('nextrack.exception_severities', []),
            'currencies' => $this->currencyService->supportedCurrencies(),
        ]);
    }

    public function edit(Shipment $shipment): View
    {
        Gate::authorize('update', $shipment);

        $shipment->load(['items', 'originLocation', 'destinationLocation']);

        return view('shipments.edit', [
            'shipment' => $shipment,
            'customers' => User::where('role', User::ROLE_CUSTOMER)->where('is_active', true)->orderBy('name')->get(),
            'operators' => User::whereIn('role', [User::ROLE_OPERATOR, User::ROLE_ADMIN])->where('is_active', true)->orderBy('name')->get(),
            'carriers' => Carrier::orderBy('name')->get(),
            'locations' => Location::orderBy('region')->orderBy('city')->get(),
            'currencies' => $this->currencyService->supportedCurrencies(),
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('update', $shipment);

        $this->shipmentService->updateShipment($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->shipment_number} updated.");
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $id = $shipment->id;
        $shipment->delete();

        $this->auditLogService->log(
            $request->user(),
            'SHIPMENT_DELETED',
            'Shipment',
            $id,
            "Deleted shipment {$number}.",
            [],
            $request
        );

        return redirect()->route('shipments.index')->with('success', "Shipment {$number} deleted.");
    }

    public function transitionStatus(TransitionShipmentStatusRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('update', $shipment);

        $validated = $request->validated();
        $this->shipmentService->transitionStatus($shipment, $validated['status'], $validated, $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Shipment status updated to {$validated['status']}.");
    }

    public function storeTrackingEvent(StoreTrackingEventRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('addTracking', $shipment);

        $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Tracking event appended to timeline.');
    }

    public function storeException(StoreExceptionRequest $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('manageException', $shipment);

        $exception = $this->exceptionService->reportException($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Exception {$exception->exception_type} logged and stakeholders notified.");
    }
}
