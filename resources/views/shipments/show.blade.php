@extends('layouts.app')

@section('title', $shipment->shipment_number)
@section('page-title', 'Shipment ' . $shipment->shipment_number)
@section('page-subtitle', $shipment->originLocation->city . ', ' . $shipment->originLocation->country . ' → ' . $shipment->destinationLocation->city . ', ' . $shipment->destinationLocation->country . ' · Carrier: ' . $shipment->carrier->name)

@section('content')
@php
    $statuses = config('nextrack.statuses', []);
    $currentIdx = array_search($shipment->current_status, $statuses, true);
    $canOperate = auth()->user()->hasRole('admin', 'operator');
@endphp

<!-- Lifecycle Progress Header -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6 min-w-0">
    <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="font-mono text-xl sm:text-2xl font-extrabold text-[#101B2D] break-all">{{ $shipment->shipment_number }}</span>
                @include('partials.status-badge', ['status' => $shipment->current_status])
                @if($shipment->is_delayed)
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#DC6262] text-white">
                        DELAYED +{{ $shipment->delay_hours }}h ({{ $shipment->delay_severity }})
                    </span>
                @elseif($shipment->delay_hours > 0)
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#F59E0B] text-[#101B2D]">
                        ETA DRIFT +{{ $shipment->delay_hours }}h (Below {{ $thresholdHours }}h threshold)
                    </span>
                @else
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-green-100 text-[#16A34A]">On Schedule</span>
                @endif
            </div>
            <div class="text-xs text-slate-500 mt-2 break-words">
                Customer: <span class="font-semibold text-[#263449]">{{ $shipment->customer?->name }}</span>
                ({{ $shipment->customer?->company_name ?: $shipment->customer?->country }})
                · Operator: <span class="font-semibold text-[#263449]">{{ $shipment->operator?->name ?? 'Unassigned' }}</span>
            </div>
        </div>

        @if($canOperate)
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('shipments.edit', $shipment) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-[#263449] hover:bg-slate-50">Edit Details</a>
                @if(auth()->user()->isAdmin())
                    <form action="{{ route('shipments.destroy', $shipment) }}" method="POST" onsubmit="return confirm('Delete this shipment permanently?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3.5 py-2 rounded-lg bg-red-50 border border-red-200 text-xs font-semibold text-[#DC6262] hover:bg-red-100">Delete</button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <!-- Stepper -->
    <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        @foreach($statuses as $idx => $st)
            @php
                $reached = $currentIdx !== false && $idx <= $currentIdx;
                $isCurrent = $idx === $currentIdx;
            @endphp
            <div class="p-3 rounded-xl border text-center min-w-0 break-words {{ $isCurrent ? 'bg-[#101B2D] text-white border-[#101B2D]' : ($reached ? 'bg-teal-50 border-[#13B8A6]/40 text-[#101B2D]' : 'bg-slate-50 border-slate-200 text-slate-400') }}">
                <div class="text-[10px] font-bold uppercase tracking-wider {{ $isCurrent ? 'text-[#13B8A6]' : '' }}">Step {{ $idx + 1 }}</div>
                <div class="text-xs font-bold mt-0.5">{{ str_replace('_', ' ', $st) }}</div>
            </div>
        @endforeach
    </div>
</div>

<!-- Key Info Cards: Multi-Currency, ETA/Delay & Weather -->
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
    <!-- Multi-Currency Valuation -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3 min-w-0 flex flex-col justify-between">
        <div class="space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Cargo &amp; Multi-Currency Valuation</div>
                <a href="{{ route('shipment-costs.index') }}" class="text-[11px] font-semibold text-[#13B8A6] hover:underline">Cost Overview →</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                <div class="p-3 rounded-xl bg-[#F4F7FA] min-w-0 break-words">
                    <div class="text-xs text-slate-500">Cargo Value</div>
                    <div class="font-bold text-[#101B2D] mt-0.5 break-words">{{ $currencyService->format($shipment->cargo_value, $shipment->cargo_currency) }}</div>
                </div>
                <div class="p-3 rounded-xl bg-[#F4F7FA] min-w-0 break-words">
                    <div class="text-xs text-slate-500">Shipping Cost</div>
                    <div class="font-bold text-[#101B2D] mt-0.5 break-words">{{ $currencyService->format($shipment->shipping_cost, $shipment->shipping_currency) }}</div>
                </div>
            </div>
        </div>
        <div class="text-xs text-slate-600 pt-2 border-t border-slate-100 break-words">
            <span class="font-semibold">{{ $shipment->cargo_type }}</span> · {{ number_format($shipment->weight, 2) }} kg · {{ number_format($shipment->volume, 2) }} m&sup3;
            <p class="text-slate-500 mt-1 break-words">{{ $shipment->cargo_description }}</p>
        </div>
    </div>

    <!-- ETA & Group A 12-Hour Delay Rule -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3 min-w-0 flex flex-col justify-between">
        <div class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500">ETA &amp; Group A Delay Analysis</div>
                <span class="text-[11px] font-semibold px-2 py-0.5 rounded bg-slate-100 text-[#101B2D] shrink-0">Threshold: {{ $thresholdHours }}h</span>
            </div>
            <div class="space-y-2 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-0.5"><span class="text-slate-500">Expected Departure (UTC):</span><span class="font-semibold text-[#101B2D]">{{ $shipment->expected_departure?->format('d M Y H:i') }}</span></div>
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-0.5"><span class="text-slate-500">Expected Arrival (UTC):</span><span class="font-semibold text-[#101B2D]">{{ $shipment->expected_arrival?->format('d M Y H:i') }}</span></div>
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-0.5"><span class="text-slate-500">Estimated Arrival / ETA:</span><span class="font-semibold text-[#101B2D]">{{ $shipment->estimated_arrival?->format('d M Y H:i') ?? '-' }}</span></div>
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-0.5"><span class="text-slate-500">Actual Arrival (UTC):</span><span class="font-semibold text-[#101B2D]">{{ $shipment->actual_arrival?->format('d M Y H:i') ?? 'Pending' }}</span></div>
            </div>
        </div>

        <div class="p-3 rounded-xl {{ $shipment->is_delayed ? 'bg-red-50 border border-red-200 text-red-800' : ($shipment->delay_hours > 0 ? 'bg-amber-50 border border-amber-200 text-amber-900' : 'bg-green-50 border border-green-200 text-green-800') }} text-xs break-words">
            @if($shipment->is_delayed)
                <div class="font-bold">Delay Breach Detected (+{{ $shipment->delay_hours }} hours · {{ $shipment->delay_severity }})</div>
                <div class="mt-1">{{ $shipment->delay_reason ?: 'ETA/Actual arrival exceeded expected arrival by >= ' . $thresholdHours . ' hours.' }}</div>
            @elseif($shipment->delay_hours > 0)
                <div class="font-bold">Minor ETA Drift (+{{ $shipment->delay_hours }} hours · {{ $shipment->delay_severity }})</div>
                <div class="mt-1">{{ $shipment->delay_reason ?: 'Within Group A 12h tolerance threshold.' }}</div>
            @else
                <div class="font-bold">On Schedule — 0.0h Delay</div>
                @if($shipment->isOnTime() === true)
                    <div class="mt-0.5">Counted as ON-TIME in Group A KPI.</div>
                @endif
            @endif
        </div>
    </div>

    <!-- External Weather API Widget -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3 min-w-0 flex flex-col justify-between md:col-span-2 xl:col-span-1">
        <div class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Destination Port Weather</div>
                <span class="text-[11px] text-[#13B8A6] font-semibold shrink-0">External API</span>
            </div>
            @if($weather && $weather['ok'])
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-lg font-bold text-[#101B2D] break-words">{{ $weather['city'] }}</div>
                        <div class="text-sm text-[#13B8A6] font-semibold break-words">{{ $weather['condition'] }}</div>
                    </div>
                    <div class="text-3xl font-display font-extrabold text-[#101B2D] shrink-0">{{ $weather['temperature_c'] }}&deg;C</div>
                </div>
                <div class="text-xs text-slate-500 break-words">
                    Wind: {{ $weather['wind_speed_kmh'] ?? '-' }} km/h · Source: {{ $weather['source'] }}
                </div>
            @else
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 break-words">
                    <div class="font-semibold text-[#101B2D]">{{ $shipment->destinationLocation->city }}, {{ $shipment->destinationLocation->country }}</div>
                    <div class="mt-1">Weather observation temporarily unavailable ({{ $weather['error'] ?? 'offline' }}).</div>
                </div>
            @endif
        </div>
        <p class="text-[11px] text-slate-400 border-t border-slate-100 pt-2 break-words">
            Informational destination weather conditions only; delay detection uses deterministic ETA vs Expected Arrival rules.
        </p>
    </div>
</div>

<!-- Interactive Live GPS Tracking Map -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-4 min-w-0">
    <!-- Live GPS Telemetry Header HUD -->
    <div class="bg-[#101B2D] text-white rounded-xl p-4 sm:p-5 space-y-3 min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <span class="relative flex h-3 w-3 shrink-0">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#13B8A6] opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 {{ $shipment->isTerminal() ? 'bg-slate-400' : ($telemetry['has_customs_hold'] ? 'bg-[#DC6262]' : 'bg-[#13B8A6]') }}"></span>
                </span>
                <span class="text-xs font-bold uppercase tracking-wider text-[#13B8A6] break-words">
                    {{ $telemetry['signal_status'] }}
                </span>
                <span class="text-[10px] px-2 py-0.5 rounded bg-slate-800 text-slate-300 font-mono shrink-0">
                    {{ $telemetry['transport_mode'] === 'AIR' ? 'AIR FREIGHT AIS' : 'OCEAN SATELLITE AIS' }}
                </span>
            </div>
            <div class="text-[11px] text-slate-300 font-mono">
                Last Ping: {{ $telemetry['current_position']['last_ping_utc'] }}
            </div>
        </div>

        <!-- Route Progress Bar -->
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-1.5">
                <span class="font-medium text-slate-300">
                    Journey Progress: <strong class="text-white" id="telemetry-progress-text">{{ $telemetry['progress_percent'] }}%</strong>
                </span>
                <span class="text-[11px] text-[#13B8A6] font-mono">
                    {{ number_format($telemetry['navigation']['traveled_km']) }} km / {{ number_format($telemetry['navigation']['total_distance_km']) }} km
                </span>
            </div>
            <div class="w-full bg-slate-800 rounded-full h-2.5 overflow-hidden">
                <div id="telemetry-progress-bar" class="h-2.5 rounded-full transition-all duration-500 {{ $telemetry['has_customs_hold'] ? 'bg-[#DC6262]' : 'bg-[#13B8A6]' }}" style="width: {{ $telemetry['progress_percent'] }}%"></div>
            </div>
            <div class="flex flex-wrap justify-between gap-2 text-[10px] text-slate-400 mt-1.5">
                <span>{{ $shipment->originLocation->city }}</span>
                <span>Remaining: {{ number_format($telemetry['navigation']['remaining_km']) }} km ({{ number_format(round($telemetry['navigation']['remaining_km'] / 1.852)) }} NM)</span>
                <span>{{ $shipment->destinationLocation->city }}</span>
            </div>
        </div>

        <!-- Live GPS Coordinates & Heading Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-800/80 text-xs">
            <div class="p-2.5 rounded-lg bg-slate-800/60 min-w-0">
                <div class="text-[10px] text-slate-400 uppercase">Live GPS Position</div>
                <div class="font-mono font-bold text-[#13B8A6] text-[11px] mt-0.5 break-words" id="telemetry-coords">
                    {{ $telemetry['current_position']['latitude'] }}, {{ $telemetry['current_position']['longitude'] }}
                </div>
            </div>
            <div class="p-2.5 rounded-lg bg-slate-800/60 min-w-0">
                <div class="text-[10px] text-slate-400 uppercase">Speed &amp; Heading</div>
                <div class="font-bold text-white text-[11px] mt-0.5 break-words" id="telemetry-nav">
                    {{ $telemetry['navigation']['speed_knots'] }} kts · {{ $telemetry['navigation']['heading_degrees'] }}&deg; {{ $telemetry['navigation']['heading_compass'] }}
                </div>
            </div>
            <div class="p-2.5 rounded-lg bg-slate-800/60 min-w-0">
                <div class="text-[10px] text-slate-400 uppercase">Current Sector</div>
                <div class="font-medium text-slate-200 text-[11px] mt-0.5 break-words" id="telemetry-sector">
                    {{ $telemetry['current_position']['location_name'] }}
                </div>
            </div>
        </div>

        <!-- Interactive Map Control Buttons -->
        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="btn-center-cargo" class="px-3 py-1.5 rounded bg-[#13B8A6] hover:bg-teal-400 text-[#101B2D] font-bold text-[11px] flex items-center gap-1 transition">
                    <span>🎯 Center on Cargo</span>
                </button>
                <button type="button" id="btn-fit-route" class="px-3 py-1.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 text-[11px] transition">
                    Fit Route
                </button>
            </div>
            <button type="button" id="btn-simulate-live" class="px-3 py-1.5 rounded border border-[#13B8A6]/60 hover:bg-[#13B8A6]/20 text-[#13B8A6] font-semibold text-[11px] flex items-center gap-1 transition">
                <span id="sim-icon">▶</span> <span id="sim-label">Simulate Live GPS Ping</span>
            </button>
        </div>
    </div>

    <!-- Leaflet Map Container -->
    <div id="shipment-map" class="h-[22rem] sm:h-[26rem] w-full rounded-xl border border-slate-200 z-10"></div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs text-slate-600">
        <div class="p-3 rounded-lg bg-[#F4F7FA] min-w-0 break-words">
            <span class="font-semibold text-[#101B2D]">Origin Port:</span> {{ $shipment->originLocation->name }} ({{ $shipment->originLocation->city }}, {{ $shipment->originLocation->country }})
        </div>
        <div class="p-3 rounded-lg bg-[#F4F7FA] min-w-0 break-words">
            <span class="font-semibold text-[#101B2D]">Destination Port:</span> {{ $shipment->destinationLocation->name }} ({{ $shipment->destinationLocation->city }}, {{ $shipment->destinationLocation->country }})
        </div>
    </div>
</div>

<!-- Chronological Tracking Timeline (Horizontal on Desktop, Vertical on Mobile) -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6 min-w-0">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
        <div>
            <h2 class="font-bold text-base text-[#101B2D]">Chronological Tracking Timeline</h2>
            <p class="text-xs text-slate-500 mt-0.5">Milestone progression from origin dispatch to European port arrival</p>
        </div>
        <span class="px-2.5 py-1 rounded-full bg-[#F4F7FA] border border-slate-200 text-xs font-semibold text-[#101B2D]">
            {{ $shipment->trackingEvents->count() }} {{ Str::plural('Event', $shipment->trackingEvents->count()) }}
        </span>
    </div>

    @if($shipment->trackingEvents->isEmpty())
        <p class="text-xs text-slate-500 py-4 text-center bg-[#F4F7FA] rounded-xl">No tracking events recorded yet.</p>
    @else
        <!-- Responsive Timeline: Vertical left-rail on mobile (< md), Horizontal grid on tablet/desktop (md+) -->
        <div class="space-y-4 border-l-2 border-slate-200 pl-4 md:border-l-0 md:pl-0 md:space-y-0 md:grid md:grid-cols-2 xl:grid-cols-4 md:gap-4">
            @foreach($shipment->trackingEvents as $event)
                <div class="relative md:flex md:flex-col min-w-0">
                    <!-- Mobile Vertical Dot -->
                    <span class="md:hidden absolute -left-[23px] top-4 w-3 h-3 rounded-full {{ $event->is_exception ? 'bg-[#DC6262]' : 'bg-[#13B8A6]' }} ring-4 ring-white"></span>

                    <!-- Desktop Horizontal Connector Rail -->
                    <div class="hidden md:flex items-center mb-3">
                        <span class="w-3.5 h-3.5 rounded-full shrink-0 {{ $event->is_exception ? 'bg-[#DC6262]' : 'bg-[#13B8A6]' }} ring-4 ring-teal-50"></span>
                        <div class="h-0.5 flex-1 ml-2 {{ $loop->last ? 'bg-transparent' : 'bg-slate-200' }}"></div>
                    </div>

                    <!-- Event Card -->
                    <div class="flex-1 p-4 rounded-xl border {{ $event->is_exception ? 'bg-red-50/50 border-red-200' : 'bg-[#F4F7FA]/80 border-slate-200' }} space-y-2 min-w-0 break-words">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold {{ $event->is_exception ? 'text-[#DC6262]' : 'text-[#101B2D]' }} break-words">
                                {{ str_replace('_', ' ', $event->event_type) }}
                            </span>
                            <span class="text-[11px] font-mono text-slate-500 shrink-0">{{ $event->event_time->format('d M Y H:i') }} UTC</span>
                        </div>
                        <div class="text-xs font-semibold text-[#13B8A6] break-words">{{ $event->location_name }}</div>
                        <p class="text-xs text-slate-600 leading-relaxed break-words">{{ $event->description }}</p>
                        <div class="text-[11px] text-slate-400 pt-1 border-t border-slate-200/70 break-words">
                            Recorded by: {{ $event->creator?->name ?? 'System' }}
                            @if($event->latitude && $event->longitude)
                                · ({{ $event->latitude }}, {{ $event->longitude }})
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<!-- Operator / Admin Action Panels -->
@if($canOperate)
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
    <!-- 1. Strict Lifecycle Status Transition -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 min-w-0">
        <h3 class="font-bold text-sm text-[#101B2D] mb-3">Advance Shipment Lifecycle</h3>
        @if($shipment->isTerminal())
            <div class="p-3 rounded-xl bg-green-50 border border-green-200 text-xs text-green-800 break-words">
                Shipment is <strong>DELIVERED</strong> (terminal status). No further status transitions are permitted.
            </div>
        @else
            <form action="{{ route('shipments.transition', $shipment) }}" method="POST" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Next Allowed Status</label>
                    <select name="status" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                        @foreach($nextStatuses as $next)
                            <option value="{{ $next }}">{{ $next }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Event Location</label>
                    <input type="text" name="location_name" placeholder="e.g. Suez Canal / Rotterdam Gate" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Timestamp (UTC)</label>
                    <input type="datetime-local" name="event_time" value="{{ now('UTC')->format('Y-m-d\TH:i') }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Milestone Description</label>
                    <input type="text" name="description" placeholder="Status update notes..." class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <button type="submit" class="w-full py-2 rounded-lg bg-[#101B2D] hover:bg-slate-800 text-white font-semibold text-sm">Transition Status</button>
            </form>
        @endif
    </div>

    <!-- 2. Append Tracking Checkpoint -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 min-w-0">
        <h3 class="font-bold text-sm text-[#101B2D] mb-3">Add Tracking Checkpoint</h3>
        <form action="{{ route('shipments.tracking.store', $shipment) }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Event Type</label>
                    <input type="text" name="event_type" value="IN_TRANSIT" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Time (UTC)</label>
                    <input type="datetime-local" name="event_time" value="{{ now('UTC')->format('Y-m-d\TH:i') }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Checkpoint Location *</label>
                <input type="text" name="location_name" required placeholder="e.g. Port of Rotterdam, Netherlands" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <input type="number" step="0.000001" name="latitude" placeholder="Latitude (e.g. 51.9244)" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <input type="number" step="0.000001" name="longitude" placeholder="Longitude (e.g. 4.4777)" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Updated ETA (Optional, triggers 12h check)</label>
                <input type="datetime-local" name="estimated_arrival" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <textarea name="description" rows="2" required placeholder="Checkpoint details..." class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"></textarea>
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-[#13B8A6] hover:bg-teal-400 text-[#101B2D] font-bold text-sm">Append Event</button>
        </form>
    </div>

    <!-- 3. Report CUSTOMS_HOLD / Exception -->
    <div class="bg-white rounded-2xl border border-red-200 shadow-sm p-5 min-w-0 md:col-span-2 xl:col-span-1">
        <h3 class="font-bold text-sm text-[#DC6262] mb-3">Report Customs Hold / Exception</h3>
        <form action="{{ route('shipments.exceptions.store', $shipment) }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Exception Type</label>
                    <select name="exception_type" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                        @foreach($exceptionTypes as $et)
                            <option value="{{ $et }}" @selected($et === 'CUSTOMS_HOLD')>{{ $et }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Severity</label>
                    <select name="severity" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                        @foreach($severities as $sev)
                            <option value="{{ $sev }}" @selected($sev === 'MEDIUM')>{{ $sev }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Location *</label>
                <input type="text" name="location_name" value="{{ $shipment->destinationLocation->name }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Revised ETA (Optional)</label>
                <input type="datetime-local" name="estimated_arrival" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <textarea name="reason" rows="2" required placeholder="Reason for customs hold or exception..." class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"></textarea>
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-[#DC6262] hover:bg-red-600 text-white font-semibold text-sm">Log Exception</button>
        </form>
    </div>
</div>
@endif

<!-- Exceptions & Cargo Items Tables -->
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 min-w-0">
        <h3 class="font-bold text-sm text-[#101B2D] mb-3">Exceptions &amp; Customs Holds ({{ $shipment->exceptions->count() }})</h3>
        @forelse($shipment->exceptions as $ex)
            <div class="p-4 rounded-xl border {{ $ex->status === 'RESOLVED' ? 'bg-slate-50 border-slate-200' : 'bg-red-50/50 border-red-200' }} mb-3 text-xs space-y-2 min-w-0 break-words">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-bold text-[#101B2D]">{{ $ex->exception_type }}</span>
                    <div class="flex flex-wrap gap-1.5">
                        @include('partials.status-badge', ['status' => $ex->severity])
                        @include('partials.status-badge', ['status' => $ex->status])
                    </div>
                </div>
                <div class="text-slate-600 break-words">{{ $ex->location_name }} · Detected: {{ $ex->detected_at->format('d M Y H:i') }} UTC</div>
                <p class="text-[#263449] break-words">{{ $ex->reason }}</p>
                @if($ex->resolved_at)
                    <div class="text-[#16A34A] font-medium break-words">Resolved {{ $ex->resolved_at->format('d M Y H:i') }} UTC — {{ $ex->resolution_notes }}</div>
                @endif
                @if($canOperate && $ex->status !== 'RESOLVED')
                    <form action="{{ route('exceptions.update', $ex) }}" method="POST" class="pt-2 border-t border-red-200/70 flex flex-wrap gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="px-2 py-1 rounded border border-slate-300 bg-white">
                            <option value="INVESTIGATING" @selected($ex->status === 'INVESTIGATING')>INVESTIGATING</option>
                            <option value="RESOLVED">RESOLVED</option>
                        </select>
                        <input type="text" name="resolution_notes" placeholder="Resolution notes..." class="flex-1 min-w-[140px] px-2 py-1 rounded border border-slate-300 bg-white">
                        <button type="submit" class="px-3 py-1 rounded bg-[#101B2D] text-white font-semibold">Update</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-xs text-slate-500">No exceptions recorded for this shipment.</p>
        @endforelse
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 min-w-0">
        <h3 class="font-bold text-sm text-[#101B2D] mb-3">Cargo Line Items ({{ $shipment->items->count() }})</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-[#F4F7FA] text-slate-500 uppercase">
                    <tr>
                        <th class="px-3 py-2">Item</th>
                        <th class="px-3 py-2">SKU / HS</th>
                        <th class="px-3 py-2">Qty</th>
                        <th class="px-3 py-2">Declared Value</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shipment->items as $item)
                        <tr>
                            <td class="px-3 py-2.5 font-medium text-[#101B2D] break-words">{{ $item->item_name }}</td>
                            <td class="px-3 py-2.5 font-mono text-slate-500">{{ $item->sku ?? '-' }} / {{ $item->hs_code ?? '-' }}</td>
                            <td class="px-3 py-2.5">{{ $item->quantity }}</td>
                            <td class="px-3 py-2.5 font-semibold whitespace-nowrap">{{ $currencyService->format($item->declared_value, $item->currency_code) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-4 text-center text-slate-500">No itemized cargo manifest lines attached.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.radar-beacon {
    position: relative;
    width: 38px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.radar-ring {
    position: absolute;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background-color: rgba(19, 184, 166, 0.5);
    animation: radar-ping 2.2s cubic-bezier(0, 0, 0.2, 1) infinite;
}
.radar-ring-delayed {
    background-color: rgba(220, 98, 98, 0.5) !important;
}
.radar-ring-2 {
    position: absolute;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background-color: rgba(19, 184, 166, 0.3);
    animation: radar-ping 2.2s cubic-bezier(0, 0, 0.2, 1) infinite 0.75s;
}
.radar-core {
    position: relative;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #101B2D;
    border: 2.5px solid #13B8A6;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 0 12px rgba(19, 184, 166, 0.9);
    color: #13B8A6;
}
.radar-core-delayed {
    border-color: #DC6262 !important;
    box-shadow: 0 0 12px rgba(220, 98, 98, 0.9) !important;
    color: #DC6262 !important;
}
@keyframes radar-ping {
    0% { transform: scale(0.5); opacity: 1; }
    100% { transform: scale(2.6); opacity: 0; }
}
</style>
@endpush

@push('scripts')
@php
    $mapEvents = $shipment->trackingEvents
        ->filter(fn($e) => $e->latitude !== null && $e->longitude !== null)
        ->map(fn($e) => [
            'lat' => (float) $e->latitude,
            'lng' => (float) $e->longitude,
            'type' => $e->event_type,
            'location' => $e->location_name,
            'time' => $e->event_time->format('d M Y H:i') . ' UTC',
            'is_exception' => (bool) $e->is_exception,
        ])->values();
@endphp
<script>
document.addEventListener('DOMContentLoaded', () => {
    const origin = [{{ (float) $shipment->originLocation->latitude }}, {{ (float) $shipment->originLocation->longitude }}];
    const dest = [{{ (float) $shipment->destinationLocation->latitude }}, {{ (float) $shipment->destinationLocation->longitude }}];
    const events = @json($mapEvents);
    const telemetry = @json($telemetry);
    const routeArc = telemetry.route_arc || [];

    const map = L.map('shipment-map', {
        zoomControl: true,
        scrollWheelZoom: true
    }).setView([telemetry.current_position.latitude, telemetry.current_position.longitude], 4);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap contributors | Nextrack Satellite GPS'
    }).addTo(map);

    // 1. Origin Marker
    const originIcon = L.divIcon({
        className: 'custom-pin',
        html: `<div style="background:#16A34A;color:white;width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 6px rgba(0,0,0,0.3);border:2px solid white;font-weight:bold;font-size:11px;">DEP</div>`,
        iconSize: [28, 28],
        iconAnchor: [14, 14]
    });
    L.marker(origin, { icon: originIcon }).addTo(map)
        .bindPopup(`<strong>Origin Port:</strong><br>${telemetry.origin.name}<br>${telemetry.origin.city}, ${telemetry.origin.country}<br><small class="text-slate-500">${origin[0]}, ${origin[1]}</small>`);

    // 2. Destination Marker
    const destIcon = L.divIcon({
        className: 'custom-pin',
        html: `<div style="background:#101B2D;color:#13B8A6;width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 6px rgba(0,0,0,0.3);border:2px solid #13B8A6;font-weight:bold;font-size:11px;">ARR</div>`,
        iconSize: [28, 28],
        iconAnchor: [14, 14]
    });
    L.marker(dest, { icon: destIcon }).addTo(map)
        .bindPopup(`<strong>Destination Port:</strong><br>${telemetry.destination.name}<br>${telemetry.destination.city}, ${telemetry.destination.country}<br><small class="text-slate-500">${dest[0]}, ${dest[1]}</small>`);

    // 3. Intermediate Checkpoints
    events.forEach(pt => {
        L.circleMarker([pt.lat, pt.lng], {
            radius: pt.is_exception ? 8 : 6,
            color: pt.is_exception ? '#DC6262' : '#13B8A6',
            fillColor: pt.is_exception ? '#DC6262' : '#13B8A6',
            fillOpacity: 0.95,
            weight: 2
        }).addTo(map).bindPopup(`
            <div style="font-size:12px;">
                <strong style="color:${pt.is_exception ? '#DC6262' : '#101B2D'};">${pt.type}</strong><br>
                <span>${pt.location}</span><br>
                <small class="text-slate-500">${pt.time}</small><br>
                <small class="font-mono">${pt.lat.toFixed(4)}, ${pt.lng.toFixed(4)}</small>
            </div>
        `);
    });

    // 4. Curved Great-Circle Trajectory
    let arcPoints = routeArc.length > 0 ? routeArc : [origin, dest];
    const fullPolyline = L.polyline(arcPoints, {
        color: '#64748B',
        weight: 3,
        dashArray: '6, 6',
        opacity: 0.7
    }).addTo(map);

    // Split arc into traveled (solid teal) and remaining (dashed)
    const progressIndex = Math.floor((telemetry.progress_percent / 100) * (arcPoints.length - 1));
    const traveledPoints = arcPoints.slice(0, progressIndex + 1);
    if (traveledPoints.length > 1) {
        L.polyline(traveledPoints, {
            color: telemetry.has_customs_hold ? '#DC6262' : '#13B8A6',
            weight: 4,
            opacity: 0.95
        }).addTo(map);
    }

    // 5. Live Pulsing GPS Cargo Marker
    const isAir = telemetry.transport_mode === 'AIR';
    const isHold = telemetry.has_customs_hold;
    const vesselSymbol = isAir
        ? `<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>`
        : `<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M20 21c-1.39 0-2.78-.47-4-1.32-2.44 1.71-5.56 1.71-8 0C6.78 20.53 5.39 21 4 21H2v2h2c1.38 0 2.74-.35 4-.99 2.52 1.29 5.48 1.29 8 0 1.26.65 2.62.99 4 .99h2v-2h-2zM3.95 19H4c1.6 0 3.02-.88 4-2 .98 1.12 2.4 2 4 2s3.02-.88 4-2c.98 1.12 2.4 2 4 2h.05l1.89-6.68c.08-.26.06-.54-.06-.78s-.34-.42-.6-.46L20 13V6c0-1.1-.9-2-2-2h-3V1h-2v3h-2V1H9v3H6c-1.1 0-2 .9-2 2v7l-1.28.18c-.26.04-.48.22-.6.46s-.14.52-.06.78L3.95 19z"/></svg>`;

    const liveGpsIcon = L.divIcon({
        className: 'gps-marker-container',
        html: `
            <div class="radar-beacon">
                <div class="radar-ring ${isHold ? 'radar-ring-delayed' : ''}"></div>
                <div class="radar-ring-2 ${isHold ? 'radar-ring-delayed' : ''}"></div>
                <div class="radar-core ${isHold ? 'radar-core-delayed' : ''}">${vesselSymbol}</div>
            </div>
        `,
        iconSize: [38, 38],
        iconAnchor: [19, 19]
    });

    let currentLat = telemetry.current_position.latitude;
    let currentLng = telemetry.current_position.longitude;
    const liveCargoMarker = L.marker([currentLat, currentLng], { icon: liveGpsIcon, zIndexOffset: 1000 }).addTo(map);

    const updatePopup = (lat, lng, name, speed, pct) => {
        liveCargoMarker.bindPopup(`
            <div style="font-size:12px;min-width:180px;">
                <div style="display:flex;align-items:center;gap:6px;font-weight:bold;color:${isHold ? '#DC6262' : '#13B8A6'};">
                    <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:${isHold ? '#DC6262' : '#13B8A6'};"></span>
                    ${telemetry.signal_status}
                </div>
                <div style="margin-top:4px;font-weight:600;color:#101B2D;">${name}</div>
                <div style="color:#64748B;font-size:11px;margin-top:2px;">
                    Position: <span class="font-mono">${lat.toFixed(4)}°, ${lng.toFixed(4)}°</span>
                </div>
                <div style="color:#64748B;font-size:11px;">Speed: <strong>${speed} kts</strong> · Course: <strong>${telemetry.navigation.heading_compass}</strong></div>
                <div style="margin-top:4px;padding:3px 6px;border-radius:4px;background:#F4F7FA;font-size:11px;font-weight:bold;color:#101B2D;">
                    Route Progress: ${pct}%
                </div>
            </div>
        `).openPopup();
    };

    updatePopup(currentLat, currentLng, telemetry.current_position.location_name, telemetry.navigation.speed_knots, telemetry.progress_percent);

    // Initial View Fit
    map.fitBounds(fullPolyline.getBounds(), { padding: [45, 45] });

    // Interactive Controls
    document.getElementById('btn-center-cargo').addEventListener('click', () => {
        map.flyTo(liveCargoMarker.getLatLng(), 6, { duration: 1.2 });
        liveCargoMarker.openPopup();
    });

    document.getElementById('btn-fit-route').addEventListener('click', () => {
        map.fitBounds(fullPolyline.getBounds(), { padding: [45, 45] });
    });

    // Real-time Simulation Animation
    let simInterval = null;
    let simStep = progressIndex;
    const simButton = document.getElementById('btn-simulate-live');
    const simIcon = document.getElementById('sim-icon');
    const simLabel = document.getElementById('sim-label');

    simButton.addEventListener('click', () => {
        if (simInterval) {
            clearInterval(simInterval);
            simInterval = null;
            simIcon.textContent = '▶';
            simLabel.textContent = 'Simulate Live GPS Ping';
            return;
        }

        simIcon.textContent = '⏸';
        simLabel.textContent = 'Pause GPS Simulation';

        simInterval = setInterval(() => {
            simStep++;
            if (simStep >= arcPoints.length) {
                simStep = 0;
            }

            const pt = arcPoints[simStep];
            liveCargoMarker.setLatLng(pt);

            const pct = Math.round((simStep / (arcPoints.length - 1)) * 100);
            const traveledKm = Math.round(telemetry.navigation.total_distance_km * (pct / 100));

            // Update DOM HUD in real time
            document.getElementById('telemetry-progress-text').textContent = `${pct}%`;
            document.getElementById('telemetry-progress-bar').style.width = `${pct}%`;
            document.getElementById('telemetry-coords').textContent = `${pt[0].toFixed(4)}°, ${pt[1].toFixed(4)}°`;

            updatePopup(pt[0], pt[1], `Simulated GPS Telemetry Fix (Waypoint ${simStep + 1}/${arcPoints.length})`, telemetry.navigation.speed_knots, pct);
        }, 1200);
    });
});
</script>
@endpush
