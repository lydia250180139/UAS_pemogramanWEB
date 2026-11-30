@extends('layouts.app')

@section('title', 'Administrator Dashboard')
@section('page-title', 'Administrator Executive Dashboard')
@section('page-subtitle', 'Group A · Southeast Asia → Europe · 12h Delay Threshold · Primary KPI: On-Time Delivery Rate')

@section('content')
@php $kpis = $dashboard['kpis']; @endphp

<!-- Group A Primary KPI Spotlight + Stat Cards -->
<div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
    <div class="xl:col-span-4 bg-[#101B2D] text-white rounded-2xl p-6 shadow-md flex flex-col justify-between border border-slate-800">
        <div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#13B8A6]">Group A Primary KPI</span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] bg-[#13B8A6]/20 text-[#13B8A6] font-semibold">Threshold {{ $dashboard['delay_threshold_hours'] }}h</span>
            </div>
            <div class="mt-3 text-sm text-slate-300">On-Time Delivery Rate</div>
            <div class="mt-1 flex items-baseline gap-3">
                <span class="text-4xl font-display font-extrabold text-white">{{ number_format($kpis['on_time_delivery_rate'], 1) }}%</span>
                <span class="text-sm text-[#13B8A6] font-medium">{{ $kpis['on_time_delivered'] }} / {{ $kpis['delivered'] }} delivered</span>
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-slate-800 text-xs text-slate-400 flex items-center justify-between">
            <span>Formula: On-Time / Delivered × 100%</span>
            <a href="{{ route('admin.reports.index') }}" class="text-[#13B8A6] hover:underline font-semibold">Full Report →</a>
        </div>
    </div>

    <div class="xl:col-span-8 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs text-slate-500 font-medium">Total Shipments</div>
            <div class="text-2xl font-bold text-[#101B2D] mt-2">{{ $kpis['total_shipments'] }}</div>
            <div class="text-[11px] text-slate-400 mt-1">All corridors</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs text-slate-500 font-medium">In Transit</div>
            <div class="text-2xl font-bold text-[#13B8A6] mt-2">{{ $kpis['in_transit'] }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Active sea/air</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs text-slate-500 font-medium">Delivered</div>
            <div class="text-2xl font-bold text-[#16A34A] mt-2">{{ $kpis['delivered'] }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Completed</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs text-slate-500 font-medium">Delayed (&ge;{{ $dashboard['delay_threshold_hours'] }}h)</div>
            <div class="text-2xl font-bold text-[#F59E0B] mt-2">{{ $kpis['delayed'] }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Threshold breached</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-red-200 shadow-sm">
            <div class="text-xs text-slate-500 font-medium">Customs Hold Cases</div>
            <div class="text-2xl font-bold text-[#DC6262] mt-2">{{ $kpis['customs_hold_cases'] }}</div>
            <div class="text-[11px] text-[#DC6262] mt-1 font-semibold">{{ $kpis['customs_hold_open'] }} open now</div>
        </div>
    </div>
</div>

<!-- Admin Infrastructure Bar -->
<div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
    <a href="{{ route('admin.users.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 hover:border-[#13B8A6] transition flex items-center justify-between">
        <div>
            <div class="text-xs text-slate-500">System Users</div>
            <div class="text-lg font-bold text-[#101B2D]">{{ $userCount }}</div>
        </div>
        <span class="text-xs font-semibold text-[#13B8A6]">Manage →</span>
    </a>
    <a href="{{ route('carriers.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 hover:border-[#13B8A6] transition flex items-center justify-between">
        <div>
            <div class="text-xs text-slate-500">Carriers</div>
            <div class="text-lg font-bold text-[#101B2D]">{{ $carrierCount }}</div>
        </div>
        <span class="text-xs font-semibold text-[#13B8A6]">Manage →</span>
    </a>
    <a href="{{ route('locations.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 hover:border-[#13B8A6] transition flex items-center justify-between">
        <div>
            <div class="text-xs text-slate-500">Locations</div>
            <div class="text-lg font-bold text-[#101B2D]">{{ $locationCount }}</div>
        </div>
        <span class="text-xs font-semibold text-[#13B8A6]">Manage →</span>
    </a>
    <a href="{{ route('shipments.create') }}" class="bg-[#13B8A6] p-4 rounded-xl text-[#101B2D] font-bold hover:bg-teal-400 transition flex items-center justify-between">
        <span>+ New Shipment</span>
        <span>→</span>
    </a>
</div>

<!-- Live GPS Fleet Map Control Tower -->
@include('partials.live-fleet-map')

<!-- 5 Chart.js Visualizations -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-sm font-bold text-[#101B2D] mb-4">Shipment by Status</h2>
        <div class="h-56"><canvas id="chartByStatus"></canvas></div>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-sm font-bold text-[#101B2D] mb-4">Shipment by Carrier</h2>
        <div class="h-56"><canvas id="chartByCarrier"></canvas></div>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-sm font-bold text-[#101B2D] mb-4">On-Time vs Delayed (Delivered)</h2>
        <div class="h-56"><canvas id="chartOnTimeVsDelayed"></canvas></div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-sm font-bold text-[#101B2D] mb-4">Monthly Delivery Performance</h2>
        <div class="h-64"><canvas id="chartMonthlyPerformance"></canvas></div>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-sm font-bold text-[#101B2D] mb-4">Exceptions &amp; Customs Hold Cases</h2>
        <div class="h-64"><canvas id="chartCustomsHold"></canvas></div>
    </div>
</div>

<!-- Watchlists & Recent Activity -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-bold text-sm text-[#101B2D]">Recent International Shipments</h2>
            <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-[#13B8A6] hover:underline">View All</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F4F7FA] text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Shipment #</th>
                        <th class="px-4 py-3">Route</th>
                        <th class="px-4 py-3">Cargo / Cost</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($recentShipments as $s)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono font-semibold text-[#101B2D]">
                                <a href="{{ route('shipments.show', $s) }}" class="hover:text-[#13B8A6]">{{ $s->shipment_number }}</a>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $s->originLocation->city }} → {{ $s->destinationLocation->city }}</td>
                            <td class="px-4 py-3 text-xs">
                                <div>{{ $currencyService->format($s->cargo_value, $s->cargo_currency) }}</div>
                                <div class="text-slate-400">Ship: {{ $currencyService->format($s->shipping_cost, $s->shipping_currency) }}</div>
                            </td>
                            <td class="px-4 py-3">@include('partials.status-badge', ['status' => $s->current_status])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="lg:col-span-5 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-bold text-sm text-[#101B2D]">Active Customs Hold Alerts</h2>
                <a href="{{ route('exceptions.index', ['type' => 'CUSTOMS_HOLD']) }}" class="text-xs font-semibold text-[#DC6262] hover:underline">Manage</a>
            </div>
            @forelse($activeCustomsHolds as $ex)
                <div class="p-3 rounded-xl bg-red-50/70 border border-red-200 mb-2 last:mb-0 text-xs">
                    <div class="flex items-center justify-between font-bold text-[#DC6262]">
                        <a href="{{ route('shipments.show', $ex->shipment) }}" class="hover:underline font-mono">{{ $ex->shipment->shipment_number }}</a>
                        <span>{{ $ex->status }}</span>
                    </div>
                    <div class="text-[#263449] mt-1">{{ $ex->location_name }}</div>
                    <div class="text-slate-600 mt-0.5">{{ $ex->reason }}</div>
                </div>
            @empty
                <p class="text-xs text-slate-500">No active customs holds.</p>
            @endforelse
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-bold text-sm text-[#101B2D]">Latest Audit Trail</h2>
                <a href="{{ route('admin.audit-logs.index') }}" class="text-xs font-semibold text-[#13B8A6] hover:underline">All Logs</a>
            </div>
            <div class="space-y-2.5">
                @foreach($recentAuditLogs as $log)
                    <div class="text-xs border-b border-slate-100 pb-2 last:border-0">
                        <div class="flex justify-between font-semibold text-[#101B2D]">
                            <span>{{ $log->action }}</span>
                            <span class="text-slate-400">{{ $log->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="text-slate-600">{{ $log->description }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- Admin Multi-Currency Financial Overview -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="font-bold text-sm text-[#101B2D]">Multi-Currency Logistic Cost Overview</h2>
            <p class="text-xs text-slate-500">Grouped by stored shipment currency (Cargo Value &amp; Freight Shipping Cost)</p>
        </div>
        <a href="{{ route('shipment-costs.index') }}" class="text-xs font-semibold text-[#13B8A6] hover:underline">Open Shipment Costs →</a>
    </div>
    <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-2.5">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Cargo Value per Currency</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                @forelse($costSummary['cargo_by_currency'] as $row)
                    <div class="p-3 rounded-xl bg-[#F4F7FA] border border-slate-200 text-xs min-w-0 break-words">
                        <div class="flex justify-between text-slate-500">
                            <span class="font-bold text-[#101B2D]">{{ $row->currency }}</span>
                            <span>{{ $row->shipment_count }} shipments</span>
                        </div>
                        <div class="font-bold text-sm text-[#101B2D] mt-1">{{ $currencyService->format((float) $row->total_amount, $row->currency) }}</div>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No cargo valuation data.</p>
                @endforelse
            </div>
        </div>

        <div class="space-y-2.5">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Shipping Cost per Currency</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                @forelse($costSummary['shipping_by_currency'] as $row)
                    <div class="p-3 rounded-xl bg-[#F4F7FA] border border-slate-200 text-xs min-w-0 break-words">
                        <div class="flex justify-between text-slate-500">
                            <span class="font-bold text-[#13B8A6]">{{ $row->currency }}</span>
                            <span>{{ $row->shipment_count }} shipments</span>
                        </div>
                        <div class="font-bold text-sm text-[#101B2D] mt-1">{{ $currencyService->format((float) $row->total_amount, $row->currency) }}</div>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No shipping cost data.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @include('partials.dashboard-charts', ['charts' => $dashboard['charts']])
@endpush
