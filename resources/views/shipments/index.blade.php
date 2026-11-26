@extends('layouts.app')

@section('title', 'Shipments')
@section('page-title', 'International Shipments')
@section('page-subtitle', 'Search, filter, sort, and track Southeast Asia → Europe cargo')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <h2 class="font-bold text-base text-[#101B2D]">Filter &amp; Search Shipments</h2>
        @if(auth()->user()->hasRole('admin', 'operator'))
            <a href="{{ route('shipments.create') }}" class="px-4 py-2 rounded-xl bg-[#13B8A6] hover:bg-teal-400 text-[#101B2D] font-bold text-sm transition">
                + Create Shipment
            </a>
        @endif
    </div>

    <form action="{{ route('shipments.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Shipment # or cargo..." class="px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:border-[#13B8A6]">

        <select name="status" class="px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:border-[#13B8A6]">
            <option value="">All Statuses</option>
            @foreach($statuses as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
            @endforeach
        </select>

        <select name="carrier_id" class="px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:border-[#13B8A6]">
            <option value="">All Carriers</option>
            @foreach($carriers as $carrier)
                <option value="{{ $carrier->id }}" @selected((string) request('carrier_id') === (string) $carrier->id)>{{ $carrier->name }}</option>
            @endforeach
        </select>

        <select name="delayed" class="px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:border-[#13B8A6]">
            <option value="">Delay Status: All</option>
            <option value="1" @selected(request('delayed') === '1')>Delayed (&ge; {{ $thresholdHours }}h)</option>
            <option value="0" @selected(request('delayed') === '0')>Not Delayed</option>
        </select>

        <select name="origin_location_id" class="px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:border-[#13B8A6]">
            <option value="">Origin: Any</option>
            @foreach($locations as $loc)
                <option value="{{ $loc->id }}" @selected((string) request('origin_location_id') === (string) $loc->id)>{{ $loc->city }}, {{ $loc->country }}</option>
            @endforeach
        </select>

        <select name="destination_location_id" class="px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:border-[#13B8A6]">
            <option value="">Destination: Any</option>
            @foreach($locations as $loc)
                <option value="{{ $loc->id }}" @selected((string) request('destination_location_id') === (string) $loc->id)>{{ $loc->city }}, {{ $loc->country }}</option>
            @endforeach
        </select>

        <input type="date" name="date_from" value="{{ request('date_from') }}" title="Expected arrival from" class="px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:border-[#13B8A6]">
        <div class="flex gap-2">
            <input type="date" name="date_to" value="{{ request('date_to') }}" title="Expected arrival to" class="flex-1 px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:border-[#13B8A6]">
            <button type="submit" class="px-4 py-2 rounded-lg bg-[#101B2D] text-white font-semibold hover:bg-slate-800">Apply</button>
            <a href="{{ route('shipments.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50">Reset</a>
        </div>
    </form>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#F4F7FA] text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">
                        <a href="{{ request()->fullUrlWithQuery(['sort' => 'shipment_number', 'dir' => ($sortBy === 'shipment_number' && $sortDir === 'asc') ? 'desc' : 'asc']) }}" class="hover:text-[#101B2D]">
                            Shipment # ↕
                        </a>
                    </th>
                    <th class="px-4 py-3">Route &amp; Carrier</th>
                    <th class="px-4 py-3">Cargo &amp; Multi-Currency</th>
                    <th class="px-4 py-3">
                        <a href="{{ request()->fullUrlWithQuery(['sort' => 'expected_arrival', 'dir' => ($sortBy === 'expected_arrival' && $sortDir === 'asc') ? 'desc' : 'asc']) }}" class="hover:text-[#101B2D]">
                            Expected / ETA ↕
                        </a>
                    </th>
                    <th class="px-4 py-3">
                        <a href="{{ request()->fullUrlWithQuery(['sort' => 'current_status', 'dir' => ($sortBy === 'current_status' && $sortDir === 'asc') ? 'desc' : 'asc']) }}" class="hover:text-[#101B2D]">
                            Status ↕
                        </a>
                    </th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($shipments as $shipment)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3.5">
                            <a href="{{ route('shipments.show', $shipment) }}" class="font-mono font-bold text-[#101B2D] hover:text-[#13B8A6]">
                                {{ $shipment->shipment_number }}
                            </a>
                            <div class="text-xs text-slate-500 mt-0.5">{{ $shipment->customer?->company_name ?: $shipment->customer?->name }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            <div class="font-semibold text-[#101B2D]">{{ $shipment->originLocation->city }}, {{ $shipment->originLocation->country }} → {{ $shipment->destinationLocation->city }}, {{ $shipment->destinationLocation->country }}</div>
                            <div class="text-slate-500 mt-0.5">{{ $shipment->carrier->name }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            <div class="font-medium text-[#101B2D]">{{ $shipment->cargo_type }} ({{ number_format($shipment->weight, 1) }} kg)</div>
                            <div class="text-slate-600 mt-0.5">Value: <span class="font-semibold">{{ $currencyService->format($shipment->cargo_value, $shipment->cargo_currency) }}</span></div>
                            <div class="text-slate-500">Freight: <span class="font-semibold">{{ $currencyService->format($shipment->shipping_cost, $shipment->shipping_currency) }}</span></div>
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            <div>Exp: {{ $shipment->expected_arrival?->format('d M Y H:i') }}</div>
                            @if($shipment->is_delayed)
                                <div class="text-[#DC6262] font-bold mt-0.5">DELAYED +{{ $shipment->delay_hours }}h ({{ $shipment->delay_severity }})</div>
                            @elseif($shipment->delay_hours > 0)
                                <div class="text-[#F59E0B] font-semibold mt-0.5">Warning +{{ $shipment->delay_hours }}h (LOW)</div>
                            @else
                                <div class="text-[#16A34A] font-medium mt-0.5">On Schedule</div>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            @include('partials.status-badge', ['status' => $shipment->current_status])
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1">
                            <a href="{{ route('shipments.show', $shipment) }}" class="inline-block px-2.5 py-1.5 rounded-lg bg-[#101B2D] text-white text-xs font-medium hover:bg-slate-800">View</a>
                            @if(auth()->user()->hasRole('admin', 'operator'))
                                <a href="{{ route('shipments.edit', $shipment) }}" class="inline-block px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-[#263449] hover:bg-slate-100">Edit</a>
                            @endif
                            @if(auth()->user()->isAdmin())
                                <form action="{{ route('shipments.destroy', $shipment) }}" method="POST" class="inline" onsubmit="return confirm('Delete shipment {{ $shipment->shipment_number }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-red-50 text-[#DC6262] border border-red-200 text-xs font-medium hover:bg-red-100">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">No shipments matched your filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-5 py-4 border-t border-slate-200">
        {{ $shipments->links() }}
    </div>
</div>
@endsection
