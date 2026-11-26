<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ExceptionController extends Controller
{
    public function __construct(
        private readonly ExceptionService $exceptionService
    ) {}

    public function index(Shipment $shipment): JsonResponse
    {
        Gate::authorize('view', $shipment);

        return response()->json([
            'success' => true,
            'data' => $shipment->exceptions()->with(['reporter:id,name', 'resolver:id,name'])->get(),
        ], 200);
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment): JsonResponse
    {
        Gate::authorize('manageException', $shipment);

        $exception = $this->exceptionService->reportException($shipment, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment exception recorded.',
            'data' => $exception,
        ], 201);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception): JsonResponse
    {
        Gate::authorize('update', $exception);

        $updated = $this->exceptionService->updateException($exception, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Exception status updated.',
            'data' => $updated,
        ], 200);
    }
}
