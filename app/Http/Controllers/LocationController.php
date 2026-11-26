<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLocationRequest;
use App\Models\Location;
use App\Services\AuditLogService;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Location::class);

        return view('locations.index', [
            'locations' => Location::orderBy('region')->orderBy('city')->paginate(12),
        ]);
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        Gate::authorize('create', Location::class);

        $data = $request->validated();
        $data['country_code'] = strtoupper($data['country_code']);
        $location = Location::create($data);

        $this->auditLogService->log($request->user(), 'LOCATION_CREATED', 'Location', $location->id, "Created location {$location->name} ({$location->city}, {$location->country}).");

        return redirect()->route('locations.index')->with('success', "Location {$location->name} added.");
    }

    public function edit(Location $location): View
    {
        Gate::authorize('update', $location);

        return view('locations.edit', ['location' => $location]);
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        Gate::authorize('update', $location);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'country_code' => ['required', 'string', 'size:2'],
            'region' => ['required', 'string', Rule::in(['SOUTHEAST_ASIA', 'EUROPE', 'TRANSIT_HUB'])],
            'address' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'location_type' => ['required', 'string', Rule::in(['PORT', 'AIRPORT', 'WAREHOUSE', 'CUSTOMS_HUB', 'DISTRIBUTION_CENTER'])],
        ]);

        $validated['country_code'] = strtoupper($validated['country_code']);
        $location->update($validated);

        $this->auditLogService->log($request->user(), 'LOCATION_UPDATED', 'Location', $location->id, "Updated location {$location->name}.");

        return redirect()->route('locations.index')->with('success', "Location {$location->name} updated.");
    }

    public function destroy(Request $request, Location $location): RedirectResponse
    {
        Gate::authorize('delete', $location);

        if ($location->originShipments()->exists() || $location->destinationShipments()->exists()) {
            return back()->with('error', 'Cannot delete a location referenced by existing shipments.');
        }

        $name = $location->name;
        $id = $location->id;
        $location->delete();

        $this->auditLogService->log($request->user(), 'LOCATION_DELETED', 'Location', $id, "Deleted location {$name}.");

        return redirect()->route('locations.index')->with('success', "Location {$name} deleted.");
    }

    public function geocode(Request $request, GeocodingService $geocodingService): JsonResponse
    {
        Gate::authorize('create', Location::class);

        $validated = $request->validate([
            'query' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $result = $geocodingService->geocode($validated['query']);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
