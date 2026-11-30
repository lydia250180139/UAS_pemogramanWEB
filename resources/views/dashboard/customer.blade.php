@extends('layouts.app')

@section('title', 'Customer Portal')
@section('page-title', 'My Shipment Visibility Dashboard')
@section('page-subtitle', 'Track your Southeast Asia → Europe cargo, ETA status, and customs notifications')

@section('content')
@php $kpis = $dashboard['kpis']; @endphp

<div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
    <div class="xl:col-span-4 bg-[#101B2D] text-white rounded-2xl p-6 shadow-md">
        <span class="text-xs font-semibold uppercase tracking-wider text-[#13B8A6]">My Performance Summary</span>
        <div class="mt-2 text-sm text-slate-300">My On-Time Delivery Rate</div>
        <div class="mt-1 flex items-baseline gap-3">
            <span class="text-4xl font-display font-extrabold">{{ number_format($kpis['on_time_delivery_rate'], 1) }}%</span>
            <span class="text-sm text-[#13B8A6]">{{ $kpis['on_time_delivered'] }}/{{ $kpis['delivered'] }} delivered</span>
        </div>
        <form action="{{ route('shipments.index') }}" method="GET" class="mt-5 flex gap-2">
            <input type="text" name="search" placeholder="Track by NXT-... number" class="flex-1 px-3 py-2 rounded-lg text-sm text-[#101B2D] focus:outline-none">
            <button type="submit" class="px-4 py-2 rounded-lg bg-[#13B8A6] text-[#101B2D] font-bold text-sm">Track</button>
        </form>
    </div>

    <div class="xl:col-span-8 grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs text-slate-500">My Shipments</div>
            <div class="text-2xl font-bold text-[#101B2D] mt-2">{{ $kpis['total_shipments'] }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs text-slate-500">In Transit</div>
            <div class="text-2xl font-bold text-[#13B8A6] mt-2">{{ $kpis['in_transit'] }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
            <div class="text-xs text-slate-500">Delivered</div>
            <div class="text-2xl font-bold text-[#16A34A] mt-2">{{ $kpis['delivered'] }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-red-200 shadow-sm">
            <div class="text-xs text-slate-500">Customs / Delayed</div>
            <div class="text-2xl font-bold text-[#DC6262] mt-2">{{ $kpis['delayed'] }}</div>
        </div>
    </div>
</div>

<!-- Live GPS Map for My Shipments -->
@include('partials.live-fleet-map')

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-sm font-bold text-[#101B2D] mb-4">My Shipments by Status</h2>
        <div class="h-52"><canvas id="chartByStatus"></canvas></div>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-sm font-bold text-[#101B2D] mb-4">My On-Time vs Delayed</h2>
        <div class="h-52"><canvas id="chartOnTimeVsDelayed"></canvas></div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-bold text-sm text-[#101B2D]">My Recent Shipments</h2>
            <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-[#13B8A6] hover:underline">View All</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F4F7FA] text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Shipment #</th>
                        <th class="px-4 py-3">Route</th>
                        <th class="px-4 py-3">Cargo &amp; Shipping</th>
                        <th class="px-4 py-3">Status / ETA</th>
                        <th class="px-4 py-3">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentShipments as $s)
                        <tr>
                            <td class="px-4 py-3 font-mono font-semibold text-[#101B2D]">{{ $s->shipment_number }}</td>
                            <td class="px-4 py-3 text-xs">{{ $s->originLocation->city }} → {{ $s->destinationLocation->city }}</td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-medium">{{ $currencyService->format($s->cargo_value, $s->cargo_currency) }}</div>
                                <div class="text-slate-400">Freight: {{ $currencyService->format($s->shipping_cost, $s->shipping_currency) }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @include('partials.status-badge', ['status' => $s->current_status])
                                @if($s->is_delayed)
                                    <div class="text-[11px] text-[#DC6262] font-semibold mt-1">Delayed +{{ $s->delay_hours }}h</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('shipments.show', $s) }}" class="text-xs font-semibold text-[#13B8A6] hover:underline">Map &amp; Timeline →</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">You have no shipments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-bold text-sm text-[#101B2D]">Latest Alerts</h2>
            <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-[#13B8A6] hover:underline">All</a>
        </div>
        <div class="space-y-3">
            @forelse($notifications as $notif)
                <div class="p-3 rounded-xl border {{ $notif->read_at ? 'bg-slate-50 border-slate-200' : 'bg-teal-50/50 border-[#13B8A6]/40' }} text-xs">
                    <div class="font-bold text-[#101B2D]">{{ $notif->title }}</div>
                    <p class="text-slate-600 mt-1">{{ $notif->message }}</p>
                    <div class="text-[11px] text-slate-400 mt-1">{{ $notif->created_at->diffForHumans() }}</div>
                </div>
            @empty
                <p class="text-xs text-slate-500">No notifications yet.</p>
            @endforelse
        </div>
    </div>
</div>

<!-- Customer Multi-Currency Cost Visibility -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="font-bold text-sm text-[#101B2D]">My Shipment Costs &amp; Multi-Currency Summary</h2>
            <p class="text-xs text-slate-500">Cargo valuations and international shipping fees grouped by database currency</p>
        </div>
        <a href="{{ route('shipment-costs.index') }}" class="text-xs font-semibold text-[#13B8A6] hover:underline">View All Shipment Costs →</a>
    </div>
    <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-2.5">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">My Cargo Value per Currency</div>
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
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">My Shipping Cost per Currency</div>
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
