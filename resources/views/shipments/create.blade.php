@extends('layouts.app')

@section('title', 'Create Shipment')
@section('page-title', 'Create International Shipment')
@section('page-subtitle', 'Assign corridor, carrier, multi-currency cargo & freight codes, and expected schedule')

@section('content')
<form action="{{ route('shipments.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6">
    @csrf

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Customer *</label>
            <select name="customer_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:border-[#13B8A6]">
                <option value="">Select customer...</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }} ({{ $customer->company_name ?: $customer->country }})</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Assigned Operator</label>
            <select name="operator_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:border-[#13B8A6]">
                <option value="">Auto / Unassigned</option>
                @foreach($operators as $op)
                    <option value="{{ $op->id }}" @selected(old('operator_id', auth()->id()) == $op->id)>{{ $op->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Carrier *</label>
            <select name="carrier_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:border-[#13B8A6]">
                <option value="">Select carrier...</option>
                @foreach($carriers as $carrier)
                    <option value="{{ $carrier->id }}" @selected(old('carrier_id') == $carrier->id)>{{ $carrier->name }} ({{ $carrier->code }})</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Origin Location (Southeast Asia) *</label>
            <select id="originSelect" name="origin_location_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:border-[#13B8A6]">
                <option value="">Select origin...</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" data-country="{{ $loc->country }}" @selected(old('origin_location_id') == $loc->id)>
                        {{ $loc->city }}, {{ $loc->country }} — {{ $loc->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Destination Location (Europe) *</label>
            <select id="destSelect" name="destination_location_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:outline-none focus:border-[#13B8A6]">
                <option value="">Select destination...</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" data-country="{{ $loc->country }}" @selected(old('destination_location_id') == $loc->id)>
                        {{ $loc->city }}, {{ $loc->country }} — {{ $loc->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Cargo Type *</label>
            <input type="text" name="cargo_type" value="{{ old('cargo_type') }}" required placeholder="e.g. Industrial Electronics" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Weight (kg) *</label>
            <input type="number" step="0.01" min="0.01" name="weight" value="{{ old('weight') }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Volume (m&sup3;) *</label>
            <input type="number" step="0.01" min="0.01" name="volume" value="{{ old('volume') }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-[#263449] mb-1">Cargo Description *</label>
        <textarea name="cargo_description" rows="2" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">{{ old('cargo_description') }}</textarea>
    </div>

    <!-- Country-Aligned Multi-Currency Section -->
    <div class="p-4 rounded-xl bg-[#F4F7FA] border border-slate-200 space-y-3">
        <div class="text-xs font-bold uppercase tracking-wider text-[#101B2D]">International Multi-Currency Valuation (Stored with Currency Code)</div>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Cargo Value *</label>
                <input type="number" step="0.01" min="0" name="cargo_value" value="{{ old('cargo_value') }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Cargo Currency *</label>
                <select id="cargoCurrencySelect" name="cargo_currency" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
                    @foreach($currencies as $code => $meta)
                        <option value="{{ $code }}" @selected(old('cargo_currency', 'IDR') === $code)>{{ $code }} — {{ $meta['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Shipping Cost *</label>
                <input type="number" step="0.01" min="0" name="shipping_cost" value="{{ old('shipping_cost') }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Shipping Currency (Incl. USD) *</label>
                <select id="shippingCurrencySelect" name="shipping_currency" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-sm">
                    @foreach($currencies as $code => $meta)
                        <option value="{{ $code }}" @selected(old('shipping_currency', 'EUR') === $code)>{{ $code }} — {{ $meta['name'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- Schedule -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Expected Departure (UTC) *</label>
            <input type="datetime-local" name="expected_departure" value="{{ old('expected_departure', now('UTC')->format('Y-m-d\TH:i')) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Expected Arrival (UTC) *</label>
            <input type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival', now('UTC')->addDays(18)->format('Y-m-d\TH:i')) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Initial Estimated Arrival / ETA (UTC)</label>
            <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival') }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
    </div>

    <!-- First Cargo Line Item -->
    <div class="p-4 rounded-xl border border-slate-200 space-y-3">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Primary Cargo Item Manifest</div>
        <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
            <input type="text" name="items[0][item_name]" value="{{ old('items.0.item_name') }}" required placeholder="Item Name *" class="md:col-span-2 px-3 py-2 rounded-lg border border-slate-300 text-sm">
            <input type="text" name="items[0][sku]" value="{{ old('items.0.sku') }}" placeholder="SKU" class="px-3 py-2 rounded-lg border border-slate-300 text-sm">
            <input type="number" min="1" name="items[0][quantity]" value="{{ old('items.0.quantity', 1) }}" required placeholder="Qty *" class="px-3 py-2 rounded-lg border border-slate-300 text-sm">
            <input type="number" step="0.01" min="0" name="items[0][declared_value]" value="{{ old('items.0.declared_value', 0) }}" placeholder="Declared Value" class="px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
    </div>

    <div class="flex items-center justify-end gap-3 pt-2">
        <a href="{{ route('shipments.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-600 hover:bg-slate-50">Cancel</a>
        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#101B2D] hover:bg-slate-800 text-white font-semibold text-sm">Create Shipment</button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const countryCurrencyMap = @json($countryCurrencies);
    const originSel = document.getElementById('originSelect');
    const destSel = document.getElementById('destSelect');
    const cargoCurr = document.getElementById('cargoCurrencySelect');
    const shipCurr = document.getElementById('shippingCurrencySelect');

    originSel.addEventListener('change', () => {
        const country = originSel.selectedOptions[0]?.dataset.country;
        if (country && countryCurrencyMap[country]) {
            cargoCurr.value = countryCurrencyMap[country];
        }
    });

    destSel.addEventListener('change', () => {
        const country = destSel.selectedOptions[0]?.dataset.country;
        if (country && countryCurrencyMap[country]) {
            shipCurr.value = countryCurrencyMap[country];
        }
    });
});
</script>
@endsection
