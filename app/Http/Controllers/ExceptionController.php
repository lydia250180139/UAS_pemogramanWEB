<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateExceptionRequest;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ShipmentException::class);

        $query = ShipmentException::query()
            ->with(['shipment.originLocation', 'shipment.destinationLocation', 'reporter', 'resolver'])
            ->latest('detected_at');

        if ($type = $request->query('type')) {
            $query->where('exception_type', $type);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($severity = $request->query('severity')) {
            $query->where('severity', $severity);
        }
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('location_name', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhereHas('shipment', fn ($sq) => $sq->where('shipment_number', 'like', "%{$search}%"));
            });
        }

        return view('exceptions.index', [
            'exceptions' => $query->paginate(12)->withQueryString(),
            'exceptionTypes' => config('nextrack.exception_types', []),
            'statuses' => config('nextrack.exception_statuses', []),
            'severities' => config('nextrack.exception_severities', []),
            'customsHoldOpenCount' => ShipmentException::where('exception_type', ShipmentException::TYPE_CUSTOMS_HOLD)
                ->where('status', '!=', ShipmentException::STATUS_RESOLVED)
                ->count(),
        ]);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception, ExceptionService $exceptionService): RedirectResponse
    {
        Gate::authorize('update', $exception);

        $exceptionService->updateException($exception, $request->validated(), $request->user());

        return back()->with('success', "Exception #{$exception->id} updated to {$exception->fresh()->status}.");
    }
}
