@extends('layouts.app')

@section('title', 'Shipment Costs & Financial Overview')
@section('page-title', auth()->user()->isCustomer() ? 'My Shipment Costs & Valuation' : 'Shipment Costs & Financial Overview')
@section('page-subtitle', 'International Multi-Currency Logistic Cost Visibility · Grouped by Original Database Currency')

@section('content')
<!-- Multi-Currency Financial Overview (Grouped Strictly by Currency — No Auto-Conversion) -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Total Cargo Value by Currency -->
    <div class="bg-[#101B2D] text-white rounded-2xl border border-slate-800 shadow-md p-5 sm:p-6 min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#13B8A6]">Cargo Value Overview</div>
                <h2 class="font-display font-bold text-base mt-0.5">Total Cargo Value per Currency</h2>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[11px] bg-slate-800 text-slate-300 font-medium">
                {{ $cargoTotalsByCurrency->count() }} {{ Str::plural('Currency', $cargoTotalsByCurrency->count()) }}
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @forelse($cargoTotalsByCurrency as $row)
                <div class="p-3.5 rounded-xl bg-slate-800/70 border border-slate-700/70 min-w-0 break-words">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-[#13B8A6] uppercase">{{ $row->currency }}</span>
                        <span class="text-[11px] text-slate-400">{{ $row->shipment_count }} {{ Str::plural('shipment', $row->shipment_count) }}</span>
                    </div>
                    <div class="text-lg font-display font-extrabold text-white mt-1 break-words">
                        {{ $currencyService->format((float) $row->total_amount, $row->currency) }}
                    </div>
                </div>
            @empty
                <div class="col-span-2 text-xs text-slate-400 py-4 text-center">No shipment cargo valuations recorded yet.</div>
            @endforelse
        </div>
    </div>

    <!-- Total Shipping Cost by Currency -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6 min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#13B8A6]">Freight &amp; Logistics Cost Overview</div>
                <h2 class="font-display font-bold text-base text-[#101B2D] mt-0.5">Total Shipping Cost per Currency</h2>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[11px] bg-[#F4F7FA] text-slate-600 border border-slate-200 font-medium">
                Original DB Values
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @forelse($shippingTotalsByCurrency as $row)
                <div class="p-3.5 rounded-xl bg-[#F4F7FA] border border-slate-200 min-w-0 break-words">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-[#13B8A6] uppercase">{{ $row->currency }}</span>
                        <span class="text-[11px] text-slate-500">{{ $row->shipment_count }} {{ Str::plural('shipment', $row->shipment_count) }}</span>
                    </div>
                    <div class="text-lg font-display font-extrabold text-[#101B2D] mt-1 break-words">
                        {{ $currencyService->format((float) $row->total_amount, $row->currency) }}
                    </div>
                </div>
            @empty
                <div class="col-span-2 text-xs text-slate-500 py-4 text-center">No shipping cost records available.</div>
            @endforelse
        </div>
    </div>
</div>

<!-- Search & Multi-Currency Filters -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
    <form action="{{ route('shipment-costs.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        <div class="lg:col-span-2">
            <label class="block text-xs font-medium text-slate-600 mb-1">Search Shipment #, Route, or Cargo</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="e.g. NXT-202611, Rotterdam, Jakarta..." class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Cargo Currency</label>
            <select name="cargo_currency" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <option value="">All Currencies</option>
                @foreach($currencies as $code => $meta)
                    <option value="{{ $code }}" @selected(strtoupper((string) request('cargo_currency')) === $code)>{{ $code }} — {{ $meta['name'] }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Shipping Currency</label>
            <select name="shipping_currency" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <option value="">All Currencies</option>
                @foreach($currencies as $code => $meta)
                    <option value="{{ $code }}" @selected(strtoupper((string) request('shipping_currency')) === $code)>{{ $code }} — {{ $meta['name'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="submit" class="px-4 py-2 rounded-lg bg-[#101B2D] hover:bg-slate-800 text-white text-sm font-semibold">Filter</button>
            <a href="{{ route('shipment-costs.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-[#263449] hover:bg-slate-50">Reset</a>
            @if($canManageCosts)
                <a href="{{ route('shipments.create') }}" class="px-3.5 py-2 rounded-lg bg-[#13B8A6] hover:bg-teal-400 text-[#101B2D] text-sm font-bold">+ Shipment</a>
            @endif
        </div>
    </form>
</div>

<!-- Shipment Costs Table -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-bold text-sm text-[#101B2D]">Shipment Cost Breakdown ({{ $shipments->total() }})</h2>
        <span class="text-xs text-slate-500">All amounts are displayed in their stored database currencies without automatic conversion.</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#F4F7FA] text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Shipment #</th>
                    <th class="px-4 py-3">Origin → Destination</th>
                    @if($canManageCosts)
                        <th class="px-4 py-3">Customer</th>
                    @endif
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Cargo Value</th>
                    <th class="px-4 py-3">Shipping Cost</th>
                    <th class="px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($shipments as $s)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <a href="{{ route('shipments.show', $s) }}" class="font-mono font-bold text-xs text-[#101B2D] hover:text-[#13B8A6] hover:underline">
                                {{ $s->shipment_number }}
                            </a>
                            <div class="text-[11px] text-slate-400">{{ $s->cargo_type }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div class="font-semibold text-[#101B2D]">
                                {{ $s->originLocation?->city }}, {{ $s->originLocation?->country }}
                                → {{ $s->destinationLocation?->city }}, {{ $s->destinationLocation?->country }}
                            </div>
                            <div class="text-slate-400">Carrier: {{ $s->carrier?->name ?? '-' }}</div>
                        </td>
                        @if($canManageCosts)
                            <td class="px-4 py-3 text-xs">
                                <div class="font-medium text-[#101B2D]">{{ $s->customer?->name ?? '-' }}</div>
                                <div class="text-slate-400">{{ $s->customer?->company_name ?: $s->customer?->country }}</div>
                            </td>
                        @endif
                        <td class="px-4 py-3">
                            @include('partials.status-badge', ['status' => $s->current_status])
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div class="font-bold text-[#101B2D]">{{ $currencyService->format((float) $s->cargo_value, $s->cargo_currency) }}</div>
                            <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-mono text-slate-600">{{ $s->cargo_currency }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div class="font-bold text-[#13B8A6]">{{ $currencyService->format((float) $s->shipping_cost, $s->shipping_currency) }}</div>
                            <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-teal-50 text-[10px] font-mono text-[#101B2D]">{{ $s->shipping_currency }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('shipments.show', $s) }}" class="px-2.5 py-1 rounded border border-slate-300 text-[#263449] font-semibold hover:bg-slate-100">
                                    Details
                                </a>
                                @if($canManageCosts)
                                    <button type="button"
                                            onclick='openCostEditModal(@json($s->id), @json($s->shipment_number), @json((float) $s->cargo_value), @json($s->cargo_currency), @json((float) $s->shipping_cost), @json($s->shipping_currency))'
                                            class="px-2.5 py-1 rounded bg-[#101B2D] text-white font-semibold hover:bg-slate-800">
                                        Edit Costs
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canManageCosts ? 7 : 6 }}" class="px-4 py-8 text-center text-slate-500 text-sm">
                            No shipment cost records match the selected filters.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($shipments->hasPages())
        <div class="px-4 py-3 border-t border-slate-200">
            {{ $shipments->links() }}
        </div>
    @endif
</div>

@if($canManageCosts)
<!-- Edit Shipment Costs Modal -->
<div id="costEditModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg overflow-hidden">
        <div class="bg-[#101B2D] text-white px-5 py-4 flex items-center justify-between">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#13B8A6]">Manage Multi-Currency Valuation</div>
                <h3 class="font-display font-bold text-base" id="modalShipmentLabel">Edit Shipment Costs</h3>
            </div>
            <button type="button" onclick="closeCostEditModal()" class="text-slate-400 hover:text-white text-lg">&times;</button>
        </div>
        <form id="costEditForm" method="POST" class="p-5 space-y-4 text-sm">
            @csrf
            @method('PATCH')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Cargo Value *</label>
                    <input type="number" step="0.01" min="0" name="cargo_value" id="modalCargoValue" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Cargo Currency *</label>
                    <select name="cargo_currency" id="modalCargoCurrency" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                        @foreach($currencies as $code => $meta)
                            <option value="{{ $code }}">{{ $code }} — {{ $meta['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Shipping Cost *</label>
                    <input type="number" step="0.01" min="0" name="shipping_cost" id="modalShippingCost" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Shipping Currency *</label>
                    <select name="shipping_currency" id="modalShippingCurrency" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                        @foreach($currencies as $code => $meta)
                            <option value="{{ $code }}">{{ $code }} — {{ $meta['name'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeCostEditModal()" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-50">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#13B8A6] hover:bg-teal-400 text-[#101B2D] text-xs font-bold">Save Cost Changes</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
function openCostEditModal(id, number, cargoVal, cargoCur, shipVal, shipCur) {
    const modal = document.getElementById('costEditModal');
    const form = document.getElementById('costEditForm');
    if (!modal || !form) return;
    form.action = `{{ url('/shipment-costs') }}/${id}`;
    document.getElementById('modalShipmentLabel').textContent = `Edit Costs · ${number}`;
    document.getElementById('modalCargoValue').value = cargoVal;
    document.getElementById('modalCargoCurrency').value = cargoCur;
    document.getElementById('modalShippingCost').value = shipVal;
    document.getElementById('modalShippingCurrency').value = shipCur;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function closeCostEditModal() {
    const modal = document.getElementById('costEditModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
@endpush
