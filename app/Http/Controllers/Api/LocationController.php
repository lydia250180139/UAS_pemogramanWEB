<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Models\Location;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LocationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Location::class);

        $locations = Location::query()
            ->when($request->query('region'), fn ($q, $region) => $q->where('region', $region))
            ->orderBy('city')
            ->paginate(25);

        return response()->json([
            'success' => true,
            'data' => $locations->items(),
            'meta' => [
                'current_page' => $locations->currentPage(),
                'total' => $locations->total(),
            ],
        ], 200);
    }

    public function store(StoreLocationRequest $request, AuditLogService $auditLogService): JsonResponse
    {
        Gate::authorize('create', Location::class);

        $data = $request->validated();
        $data['country_code'] = strtoupper($data['country_code']);
        $location = Location::create($data);

        $auditLogService->log($request->user(), 'API_LOCATION_CREATED', 'Location', $location->id, "Created location {$location->name} via API.", [], $request);

        return response()->json([
            'success' => true,
            'message' => 'Location created successfully.',
            'data' => $location,
        ], 201);
    }
}
