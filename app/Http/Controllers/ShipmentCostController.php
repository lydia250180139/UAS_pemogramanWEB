<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\AuditLogService;
use App\Services\CurrencyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShipmentCostController extends Controller
{
    public function __construct(
        private readonly CurrencyService $currencyService,
        private readonly AuditLogService $auditLogService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Shipment::class);

        $user = $request->user();
        $baseQuery = Shipment::query();

        if ($user->isCustomer()) {
            $baseQuery->where('customer_id', $user->id);
        }

        // Grouped summaries strictly per database currency (no fabricated conversion)
        $cargoTotalsByCurrency = (clone $baseQuery)
            ->select('cargo_currency as currency', DB::raw('SUM(cargo_value) as total_amount'), DB::raw('COUNT(*) as shipment_count'))
            ->groupBy('cargo_currency')
            ->orderBy('cargo_currency')
            ->get();

        $shippingTotalsByCurrency = (clone $baseQuery)
            ->select('shipping_currency as currency', DB::raw('SUM(shipping_cost) as total_amount'), DB::raw('COUNT(*) as shipment_count'))
            ->groupBy('shipping_currency')
            ->orderBy('shipping_currency')
            ->get();

        $query = (clone $baseQuery)
            ->with(['customer:id,name,company_name,country', 'carrier:id,name,code', 'originLocation', 'destinationLocation'])
            ->latest('created_at');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                    ->orWhere('cargo_type', 'like', "%{$search}%")
                    ->orWhereHas('originLocation', fn ($lq) => $lq->where('city', 'like', "%{$search}%")->orWhere('country', 'like', "%{$search}%"))
                    ->orWhereHas('destinationLocation', fn ($lq) => $lq->where('city', 'like', "%{$search}%")->orWhere('country', 'like', "%{$search}%"));
            });
        }

        if ($cargoCurrency = $request->query('cargo_currency')) {
            $query->where('cargo_currency', strtoupper($cargoCurrency));
        }

        if ($shippingCurrency = $request->query('shipping_currency')) {
            $query->where('shipping_currency', strtoupper($shippingCurrency));
        }

        if ($status = $request->query('status')) {
            $query->where('current_status', $status);
        }

        $shipments = $query->paginate(12)->withQueryString();

        return view('shipment-costs.index', [
            'shipments' => $shipments,
            'cargoTotalsByCurrency' => $cargoTotalsByCurrency,
            'shippingTotalsByCurrency' => $shippingTotalsByCurrency,
            'currencies' => $this->currencyService->supportedCurrencies(),
            'statuses' => config('nextrack.statuses', []),
            'currencyService' => $this->currencyService,
            'canManageCosts' => $user->hasRole('admin', 'operator'),
        ]);
    }

    public function update(Request $request, Shipment $shipment): RedirectResponse
    {
        Gate::authorize('update', $shipment);

        $supportedCodes = array_keys($this->currencyService->supportedCurrencies());

        $validated = $request->validate([
            'cargo_value' => ['required', 'numeric', 'min:0'],
            'cargo_currency' => ['required', 'string', 'size:3', Rule::in($supportedCodes)],
            'shipping_cost' => ['required', 'numeric', 'min:0'],
            'shipping_currency' => ['required', 'string', 'size:3', Rule::in($supportedCodes)],
        ]);

        $shipment->update([
            'cargo_value' => $validated['cargo_value'],
            'cargo_currency' => strtoupper($validated['cargo_currency']),
            'shipping_cost' => $validated['shipping_cost'],
            'shipping_currency' => strtoupper($validated['shipping_currency']),
        ]);

        $this->auditLogService->log(
            $request->user(),
            'SHIPMENT_COSTS_UPDATED',
            'Shipment',
            $shipment->id,
            "Updated multi-currency cost visibility for {$shipment->shipment_number}.",
            [
                'cargo_value' => $shipment->cargo_value,
                'cargo_currency' => $shipment->cargo_currency,
                'shipping_cost' => $shipment->shipping_cost,
                'shipping_currency' => $shipment->shipping_currency,
            ]
        );

        return redirect()
            ->route('shipment-costs.index')
            ->with('success', "Cost & currency values updated for {$shipment->shipment_number}.");
    }
}
