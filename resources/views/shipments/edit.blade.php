@extends('layouts.app')

@section('title', 'Edit ' . $shipment->shipment_number)
@section('page-title', 'Edit Shipment ' . $shipment->shipment_number)
@section('page-subtitle', 'Update carrier, cargo details, currencies, or ETA (Status transitions are managed on the detail view)')

@section('content')
<form action="{{ route('shipments.update', $shipment) }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Customer</label>
            <select name="customer_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(old('customer_id', $shipment->customer_id) == $customer->id)>{{ $customer->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Operator</label>
            <select name="operator_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <option value="">Unassigned</option>
                @foreach($operators as $op)
                    <option value="{{ $op->id }}" @selected(old('operator_id', $shipment->operator_id) == $op->id)>{{ $op->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Carrier</label>
            <select name="carrier_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                @foreach($carriers as $carrier)
                    <option value="{{ $carrier->id }}" @selected(old('carrier_id', $shipment->carrier_id) == $carrier->id)>{{ $carrier->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Origin Location</label>
            <select name="origin_location_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @selected(old('origin_location_id', $shipment->origin_location_id) == $loc->id)>{{ $loc->city }}, {{ $loc->country }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Destination Location</label>
            <select name="destination_location_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @selected(old('destination_location_id', $shipment->destination_location_id) == $loc->id)>{{ $loc->city }}, {{ $loc->country }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Cargo Type</label>
            <input type="text" name="cargo_type" value="{{ old('cargo_type', $shipment->cargo_type) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Weight (kg)</label>
            <input type="number" step="0.01" name="weight" value="{{ old('weight', $shipment->weight) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Volume (m&sup3;)</label>
            <input type="number" step="0.01" name="volume" value="{{ old('volume', $shipment->volume) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-[#263449] mb-1">Cargo Description</label>
        <textarea name="cargo_description" rows="2" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">{{ old('cargo_description', $shipment->cargo_description) }}</textarea>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Cargo Value</label>
            <input type="number" step="0.01" name="cargo_value" value="{{ old('cargo_value', $shipment->cargo_value) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Cargo Currency</label>
            <select name="cargo_currency" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                @foreach($currencies as $code => $meta)
                    <option value="{{ $code }}" @selected(old('cargo_currency', $shipment->cargo_currency) === $code)>{{ $code }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Shipping Cost</label>
            <input type="number" step="0.01" name="shipping_cost" value="{{ old('shipping_cost', $shipment->shipping_cost) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Shipping Currency</label>
            <select name="shipping_currency" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                @foreach($currencies as $code => $meta)
                    <option value="{{ $code }}" @selected(old('shipping_currency', $shipment->shipping_currency) === $code)>{{ $code }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Expected Departure (UTC)</label>
            <input type="datetime-local" name="expected_departure" value="{{ old('expected_departure', $shipment->expected_departure?->format('Y-m-d\TH:i')) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Expected Arrival (UTC)</label>
            <input type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival', $shipment->expected_arrival?->format('Y-m-d\TH:i')) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-[#263449] mb-1">Estimated Arrival / ETA (UTC)</label>
            <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival', $shipment->estimated_arrival?->format('Y-m-d\TH:i')) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-[#263449] mb-1">Delay / Operational Notes</label>
        <input type="text" name="delay_reason" value="{{ old('delay_reason', $shipment->delay_reason) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('shipments.show', $shipment) }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-600">Cancel</a>
        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#101B2D] text-white font-semibold text-sm hover:bg-slate-800">Save Changes</button>
    </div>
</form>
@endsection
