<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCarrierRequest;
use App\Models\Carrier;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CarrierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Carrier::class);

        $carriers = Carrier::query()
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderBy('name')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $carriers->items(),
            'meta' => [
                'current_page' => $carriers->currentPage(),
                'total' => $carriers->total(),
            ],
        ], 200);
    }

    public function store(StoreCarrierRequest $request, AuditLogService $auditLogService): JsonResponse
    {
        Gate::authorize('create', Carrier::class);

        $carrier = Carrier::create($request->validated());
        $auditLogService->log($request->user(), 'API_CARRIER_CREATED', 'Carrier', $carrier->id, "Created carrier {$carrier->name} via API.", [], $request);

        return response()->json([
            'success' => true,
            'message' => 'Carrier created successfully.',
            'data' => $carrier,
        ], 201);
    }
}
