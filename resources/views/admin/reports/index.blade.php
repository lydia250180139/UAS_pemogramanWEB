@extends('layouts.app')

@section('title', 'KPI Reports')
@section('page-title', 'Group A Operational & On-Time Delivery Reports')
@section('page-subtitle', 'Carrier SLA performance, On-Time Delivery Rate, and Customs Hold accountability')

@section('content')
@php $kpis = $dashboard['kpis']; @endphp

<div class="bg-[#101B2D] text-white rounded-2xl p-6 grid grid-cols-1 md:grid-cols-4 gap-6">
    <div>
        <div class="text-xs text-[#13B8A6] uppercase font-bold">Group A Primary KPI</div>
        <div class="text-3xl font-extrabold mt-1">{{ number_format($kpis['on_time_delivery_rate'], 1) }}%</div>
        <div class="text-xs text-slate-400 mt-1">{{ $kpis['on_time_delivered'] }} of {{ $kpis['delivered'] }} delivered on time</div>
    </div>
    <div>
        <div class="text-xs text-slate-400 uppercase">Delayed Shipments (&ge;{{ $dashboard['delay_threshold_hours'] }}h)</div>
        <div class="text-3xl font-extrabold text-[#F59E0B] mt-1">{{ $kpis['delayed'] }}</div>
    </div>
    <div>
        <div class="text-xs text-slate-400 uppercase">Customs Hold Cases</div>
        <div class="text-3xl font-extrabold text-[#DC6262] mt-1">{{ $kpis['customs_hold_cases'] }}</div>
        <div class="text-xs text-slate-400 mt-1">{{ $kpis['customs_hold_open'] }} currently unresolved</div>
    </div>
    <div>
        <div class="text-xs text-slate-400 uppercase">Corridor</div>
        <div class="text-lg font-bold mt-2">{{ $dashboard['corridor'] }}</div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 font-bold text-sm text-[#101B2D]">Carrier On-Time Delivery Breakdown</div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#F4F7FA] text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Carrier</th>
                    <th class="px-4 py-3">Total Shipments</th>
                    <th class="px-4 py-3">Delivered</th>
                    <th class="px-4 py-3">On-Time</th>
                    <th class="px-4 py-3">Delayed</th>
                    <th class="px-4 py-3">On-Time Delivery Rate</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($carrierPerformance as $row)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-[#101B2D]">{{ $row['name'] }} <span class="text-xs font-mono text-[#13B8A6]">({{ $row['code'] }})</span></td>
                        <td class="px-4 py-3">{{ $row['total'] }}</td>
                        <td class="px-4 py-3">{{ $row['delivered'] }}</td>
                        <td class="px-4 py-3 text-[#16A34A] font-semibold">{{ $row['on_time'] }}</td>
                        <td class="px-4 py-3 text-[#DC6262] font-semibold">{{ $row['delayed'] }}</td>
                        <td class="px-4 py-3 font-bold">{{ number_format($row['on_time_rate'], 1) }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 font-bold text-sm text-[#101B2D]">Customs Hold Case Ledger (Group A Primary Exception)</div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#F4F7FA] text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Shipment #</th>
                    <th class="px-4 py-3">Location</th>
                    <th class="px-4 py-3">Severity</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Detected / Resolved</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($customsHoldSummary as $case)
                    <tr>
                        <td class="px-4 py-3 font-mono font-semibold">
                            <a href="{{ route('shipments.show', $case->shipment) }}" class="text-[#101B2D] hover:text-[#13B8A6]">{{ $case->shipment->shipment_number }}</a>
                        </td>
                        <td class="px-4 py-3 text-xs">{{ $case->location_name }}</td>
                        <td class="px-4 py-3">@include('partials.status-badge', ['status' => $case->severity])</td>
                        <td class="px-4 py-3">@include('partials.status-badge', ['status' => $case->status])</td>
                        <td class="px-4 py-3 text-xs">
                            <div>Detected: {{ $case->detected_at->format('d M Y H:i') }}</div>
                            <div class="text-slate-500">Resolved: {{ $case->resolved_at?->format('d M Y H:i') ?? 'Pending' }}</div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
