@extends('layouts.app')

@section('title', 'Operator Dashboard')
@section('page-title', 'Logistics Operator Control Tower')
@section('page-subtitle', 'Operational Shipment Execution · Tracking Milestones · Customs Hold Resolution')

@section('content')
@php $kpis = $dashboard['kpis']; @endphp

<div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
    <div class="xl:col-span-4 bg-[#101B2D] text-white rounded-2xl p-6 shadow-md flex flex-col justify-between">
        <div>
            <span class="text-xs font-semibold uppercase tracking-wider text-[#13B8A6]">Group A KPI Target</span>
            <div class="mt-2 text-sm text-slate-300">On-Time Delivery Rate</div>
            <div class="mt-1 flex items-baseline gap-3">
                <span class="text-4xl font-display font-extrabold">{{ number_format($kpis['on_time_delivery_rate'], 1) }}%</span>
                <span class="text-sm text-[#13B8A6]">{{ $kpis['on_time_delivered'] }}/{{ $kpis['delivered'] }} on time</span>
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-slate-800 flex items-center justify-between text-xs">
            <span class="text-slate-400">Threshold: {{ $dashboard['delay_threshold_hours'] }} hours</span>
            <a href="{{ route('shipments.create') }}" class="px-3 py-1.5 rounded-lg bg-[#13B8A6] text-[#101B2D] font-bold">+ Create Shipment</a>
        </div>
    </div>

    <div class="xl:col-span-8 grid grid-cols-2 sm:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs text-slate-500">Total Shipments</div>
            <div class="text-2xl font-bold text-[#101B2D] mt-2">{{ $kpis['total_shipments'] }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs text-slate-500">In Transit</div>
            <div class="text-2xl font-bold text-[#13B8A6] mt-2">{{ $kpis['in_transit'] }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs text-slate-500">Pending Dispatch</div>
            <div class="text-2xl font-bold text-sky-600 mt-2">{{ $pendingTransitionCount }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs text-slate-500">Delayed (&ge;12h)</div>
            <div class="text-2xl font-bold text-[#F59E0B] mt-2">{{ $kpis['delayed'] }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-red-200 shadow-sm">
            <div class="text-xs text-slate-500">Open Customs Hold</div>
            <div class="text-2xl font-bold text-[#DC6262] mt-2">{{ $kpis['customs_hold_open'] }}</div>
        </div>
    </div>
</div>

<!-- Live GPS Fleet Map Control Tower -->
@include('partials.live-fleet-map')

<!-- Operational Charts -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-sm font-bold text-[#101B2D] mb-4">Shipment Pipeline by Status</h2>
        <div class="h-52"><canvas id="chartByStatus"></canvas></div>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-sm font-bold text-[#101B2D] mb-4">On-Time vs Delayed</h2>
        <div class="h-52"><canvas id="chartOnTimeVsDelayed"></canvas></div>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-sm font-bold text-[#101B2D] mb-4">Exceptions &amp; Customs Hold</h2>
        <div class="h-52"><canvas id="chartCustomsHold"></canvas></div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-bold text-sm text-[#101B2D]">Assigned &amp; Active Shipments</h2>
            <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-[#13B8A6] hover:underline">Manage All</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F4F7FA] text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Shipment #</th>
                        <th class="px-4 py-3">Corridor</th>
                        <th class="px-4 py-3">ETA / Delay</th>
                        <th class="px-4 py-3">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($recentShipments as $s)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono font-semibold">
                                {{ $s->shipment_number }}
                                <div class="mt-1">@include('partials.status-badge', ['status' => $s->current_status])</div>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $s->originLocation->city }} → {{ $s->destinationLocation->city }}</td>
                            <td class="px-4 py-3 text-xs">
                                <div>{{ $s->expected_arrival->format('d M Y') }}</div>
                                @if($s->is_delayed)
                                    <span class="text-[#DC6262] font-semibold">+{{ $s->delay_hours }}h ({{ $s->delay_severity }})</span>
                                @elseif($s->delay_hours > 0)
                                    <span class="text-[#F59E0B] font-medium">+{{ $s->delay_hours }}h warning</span>
                                @else
                                    <span class="text-[#16A34A]">On schedule</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('shipments.show', $s) }}" class="px-3 py-1.5 rounded-lg bg-[#101B2D] text-white text-xs font-medium hover:bg-slate-800">Update</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-bold text-sm text-[#101B2D]">Priority Customs Hold Queue</h2>
            <a href="{{ route('exceptions.index') }}" class="text-xs font-semibold text-[#13B8A6] hover:underline">Exception Console →</a>
        </div>
        @forelse($activeCustomsHolds as $ex)
            <div class="p-4 rounded-xl bg-red-50/60 border border-red-200 mb-3 text-xs">
                <div class="flex justify-between font-bold text-[#DC6262]">
                    <a href="{{ route('shipments.show', $ex->shipment) }}" class="font-mono hover:underline">{{ $ex->shipment->shipment_number }}</a>
                    <span>{{ $ex->severity }} · {{ $ex->status }}</span>
                </div>
                <div class="font-medium text-[#101B2D] mt-1">{{ $ex->location_name }}</div>
                <p class="text-slate-600 mt-1">{{ $ex->reason }}</p>
            </div>
        @empty
            <p class="text-sm text-slate-500">All customs holds are currently resolved.</p>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
    @include('partials.dashboard-charts', ['charts' => $dashboard['charts']])
@endpush
