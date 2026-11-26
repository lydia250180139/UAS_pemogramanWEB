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
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-3">
                <span class="font-mono text-2xl font-extrabold text-[#101B2D]">{{ $shipment->shipment_number }}</span>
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
            <div class="text-xs text-slate-500 mt-1">
                Customer: <span class="font-semibold text-[#263449]">{{ $shipment->customer?->name }}</span>
                ({{ $shipment->customer?->company_name ?: $shipment->customer?->country }})
                · Operator: <span class="font-semibold text-[#263449]">{{ $shipment->operator?->name ?? 'Unassigned' }}</span>
            </div>
        </div>

        @if($canOperate)
            <div class="flex items-center gap-2">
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
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
        @foreach($statuses as $idx => $st)
            @php
                $reached = $currentIdx !== false && $idx <= $currentIdx;
                $isCurrent = $idx === $currentIdx;
            @endphp
            <div class="p-3 rounded-xl border text-center {{ $isCurrent ? 'bg-[#101B2D] text-white border-[#101B2D]' : ($reached ? 'bg-teal-50 border-[#13B8A6]/40 text-[#101B2D]' : 'bg-slate-50 border-slate-200 text-slate-400') }}">
                <div class="text-[10px] font-bold uppercase tracking-wider {{ $isCurrent ? 'text-[#13B8A6]' : '' }}">Step {{ $idx + 1 }}</div>
                <div class="text-xs font-bold mt-0.5">{{ str_replace('_', ' ', $st) }}</div>
            </div>
        @endforeach
    </div>
</div>

<!-- Key Info Cards: Multi-Currency, ETA/Delay & Weather -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Multi-Currency Valuation -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Cargo &amp; Multi-Currency Valuation</div>
        <div class="grid grid-cols-2 gap-3 text-sm">
            <div class="p-3 rounded-xl bg-[#F4F7FA]">
                <div class="text-xs text-slate-500">Cargo Value</div>
                <div class="font-bold text-[#101B2D] mt-0.5">{{ $currencyService->format($shipment->cargo_value, $shipment->cargo_currency) }}</div>
            </div>
            <div class="p-3 rounded-xl bg-[#F4F7FA]">
                <div class="text-xs text-slate-500">Shipping Cost</div>
                <div class="font-bold text-[#101B2D] mt-0.5">{{ $currencyService->format($shipment->shipping_cost, $shipment->shipping_currency) }}</div>
            </div>
        </div>
        <div class="text-xs text-slate-600">
            <span class="font-semibold">{{ $shipment->cargo_type }}</span> · {{ number_format($shipment->weight, 2) }} kg · {{ number_format($shipment->volume, 2) }} m&sup3;
            <p class="text-slate-500 mt-1">{{ $shipment->cargo_description }}</p>
        </div>

        <!-- Optional Live Exchange Rate Preview -->
        <form action="{{ route('shipments.show', $shipment) }}" method="GET" class="pt-2 border-t border-slate-100 flex items-center gap-2 text-xs">
            <span class="text-slate-500">Quote shipping in:</span>
            <select name="convert_to" class="px-2 py-1 rounded border border-slate-300 bg-white">
                @foreach($currencies as $code => $meta)
                    <option value="{{ $code }}" @selected(($convertTo ?? $shipment->shipping_currency) === $code)>{{ $code }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-2.5 py-1 rounded bg-[#101B2D] text-white font-semibold">Check Rate</button>
        </form>

        @if($convertedShipping)
            <div class="p-2.5 rounded-lg text-xs {{ $convertedShipping['converted'] ? 'bg-teal-50 border border-[#13B8A6]/30 text-[#101B2D]' : 'bg-amber-50 border border-amber-200 text-amber-800' }}">
                @if($convertedShipping['converted'])
                    <div>Converted: <strong>{{ $convertedShipping['converted_formatted'] }}</strong></div>
                    <div class="text-[11px] text-slate-600">Rate: 1 {{ $convertedShipping['original_currency'] }} = {{ $convertedShipping['rate'] }} {{ $convertedShipping['target_currency'] }} ({{ $convertedShipping['updated_at'] }})</div>
                @else
                    <div>Live rate unavailable ({{ $convertedShipping['error'] }}). Original amount: <strong>{{ $convertedShipping['original_formatted'] }}</strong></div>
                @endif
            </div>
        @endif
    </div>

    <!-- ETA & Group A 12-Hour Delay Rule -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
        <div class="flex items-center justify-between">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">ETA &amp; Group A Delay Analysis</div>
            <span class="text-[11px] font-semibold px-2 py-0.5 rounded bg-slate-100 text-[#101B2D]">Threshold: {{ $thresholdHours }}h</span>
        </div>
        <div class="space-y-2 text-xs">
            <div class="flex justify-between"><span class="text-slate-500">Expected Departure (UTC):</span><span class="font-semibold">{{ $shipment->expected_departure?->format('d M Y H:i') }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Expected Arrival (UTC):</span><span class="font-semibold">{{ $shipment->expected_arrival?->format('d M Y H:i') }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Estimated Arrival / ETA:</span><span class="font-semibold">{{ $shipment->estimated_arrival?->format('d M Y H:i') ?? '-' }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Actual Arrival (UTC):</span><span class="font-semibold">{{ $shipment->actual_arrival?->format('d M Y H:i') ?? 'Pending' }}</span></div>
        </div>

        <div class="p-3 rounded-xl {{ $shipment->is_delayed ? 'bg-red-50 border border-red-200 text-red-800' : ($shipment->delay_hours > 0 ? 'bg-amber-50 border border-amber-200 text-amber-900' : 'bg-green-50 border border-green-200 text-green-800') }} text-xs">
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
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
        <div class="flex items-center justify-between">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Destination Port Weather</div>
            <span class="text-[11px] text-[#13B8A6] font-semibold">External API</span>
        </div>
        @if($weather && $weather['ok'])
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-lg font-bold text-[#101B2D]">{{ $weather['city'] }}</div>
                    <div class="text-sm text-[#13B8A6] font-semibold">{{ $weather['condition'] }}</div>
                </div>
                <div class="text-3xl font-display font-extrabold text-[#101B2D]">{{ $weather['temperature_c'] }}&deg;C</div>
            </div>
            <div class="text-xs text-slate-500">
                Wind: {{ $weather['wind_speed_kmh'] ?? '-' }} km/h · Source: {{ $weather['source'] }}
            </div>
        @else
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                <div class="font-semibold text-[#101B2D]">{{ $shipment->destinationLocation->city }}, {{ $shipment->destinationLocation->country }}</div>
                <div class="mt-1">Weather observation temporarily unavailable ({{ $weather['error'] ?? 'offline' }}).</div>
            </div>
        @endif
        <p class="text-[11px] text-slate-400 border-t border-slate-100 pt-2">
            Informational destination weather conditions only; delay detection uses deterministic ETA vs Expected Arrival rules.
        </p>
    </div>
</div>

<!-- Interactive Tracking Map + Timeline -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-base text-[#101B2D]">Interactive Route &amp; Checkpoint Map</h2>
            <span class="text-xs text-slate-500">Operator-entered checkpoints · Leaflet &amp; OpenStreetMap</span>
        </div>
        <div id="shipment-map" class="h-96 rounded-xl border border-slate-200 z-10"></div>
        <div class="grid grid-cols-2 gap-3 text-xs text-slate-600">
            <div class="p-2.5 rounded-lg bg-[#F4F7FA]">
                <span class="font-semibold text-[#101B2D]">Origin:</span> {{ $shipment->originLocation->name }} ({{ $shipment->originLocation->latitude }}, {{ $shipment->originLocation->longitude }})
            </div>
            <div class="p-2.5 rounded-lg bg-[#F4F7FA]">
                <span class="font-semibold text-[#101B2D]">Destination:</span> {{ $shipment->destinationLocation->name }} ({{ $shipment->destinationLocation->latitude }}, {{ $shipment->destinationLocation->longitude }})
            </div>
        </div>
    </div>

    <!-- Chronological Timeline -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <h2 class="font-bold text-base text-[#101B2D] mb-4">Chronological Tracking Timeline</h2>
        <div class="space-y-4 border-l-2 border-slate-200 pl-4 max-h-[28rem] overflow-y-auto pr-2">
            @foreach($shipment->trackingEvents as $event)
                <div class="relative pb-2">
                    <span class="absolute -left-[21px] top-1 w-3 h-3 rounded-full {{ $event->is_exception ? 'bg-[#DC6262]' : 'bg-[#13B8A6]' }} ring-4 ring-white"></span>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold {{ $event->is_exception ? 'text-[#DC6262]' : 'text-[#101B2D]' }}">
                            {{ str_replace('_', ' ', $event->event_type) }}
                        </span>
                        <span class="text-[11px] text-slate-500">{{ $event->event_time->format('d M Y H:i') }} UTC</span>
                    </div>
                    <div class="text-xs font-medium text-[#13B8A6] mt-0.5">{{ $event->location_name }}</div>
                    <p class="text-xs text-slate-600 mt-1">{{ $event->description }}</p>
                    <div class="text-[11px] text-slate-400 mt-0.5">
                        Recorded by: {{ $event->creator?->name ?? 'System' }}
                        @if($event->latitude && $event->longitude)
                            · ({{ $event->latitude }}, {{ $event->longitude }})
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Operator / Admin Action Panels -->
@if($canOperate)
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- 1. Strict Lifecycle Status Transition -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <h3 class="font-bold text-sm text-[#101B2D] mb-3">Advance Shipment Lifecycle</h3>
        @if($shipment->isTerminal())
            <div class="p-3 rounded-xl bg-green-50 border border-green-200 text-xs text-green-800">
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
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <h3 class="font-bold text-sm text-[#101B2D] mb-3">Add Tracking Checkpoint</h3>
        <form action="{{ route('shipments.tracking.store', $shipment) }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <div class="grid grid-cols-2 gap-2">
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
            <div class="grid grid-cols-2 gap-2">
                <input type="number" step="0.000001" name="latitude" placeholder="Latitude (e.g. 51.9244)" class="px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <input type="number" step="0.000001" name="longitude" placeholder="Longitude (e.g. 4.4777)" class="px-3 py-2 rounded-lg border border-slate-300 text-sm">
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
    <div class="bg-white rounded-2xl border border-red-200 shadow-sm p-5">
        <h3 class="font-bold text-sm text-[#DC6262] mb-3">Report Customs Hold / Exception</h3>
        <form action="{{ route('shipments.exceptions.store', $shipment) }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <div class="grid grid-cols-2 gap-2">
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
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <h3 class="font-bold text-sm text-[#101B2D] mb-3">Exceptions &amp; Customs Holds ({{ $shipment->exceptions->count() }})</h3>
        @forelse($shipment->exceptions as $ex)
            <div class="p-4 rounded-xl border {{ $ex->status === 'RESOLVED' ? 'bg-slate-50 border-slate-200' : 'bg-red-50/50 border-red-200' }} mb-3 text-xs space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-bold text-[#101B2D]">{{ $ex->exception_type }}</span>
                    <div class="flex gap-1.5">
                        @include('partials.status-badge', ['status' => $ex->severity])
                        @include('partials.status-badge', ['status' => $ex->status])
                    </div>
                </div>
                <div class="text-slate-600">{{ $ex->location_name }} · Detected: {{ $ex->detected_at->format('d M Y H:i') }} UTC</div>
                <p class="text-[#263449]">{{ $ex->reason }}</p>
                @if($ex->resolved_at)
                    <div class="text-[#16A34A] font-medium">Resolved {{ $ex->resolved_at->format('d M Y H:i') }} UTC — {{ $ex->resolution_notes }}</div>
                @endif
                @if($canOperate && $ex->status !== 'RESOLVED')
                    <form action="{{ route('exceptions.update', $ex) }}" method="POST" class="pt-2 border-t border-red-200/70 flex flex-wrap gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="px-2 py-1 rounded border border-slate-300 bg-white">
                            <option value="INVESTIGATING" @selected($ex->status === 'INVESTIGATING')>INVESTIGATING</option>
                            <option value="RESOLVED">RESOLVED</option>
                        </select>
                        <input type="text" name="resolution_notes" placeholder="Resolution notes..." class="flex-1 px-2 py-1 rounded border border-slate-300 bg-white">
                        <button type="submit" class="px-3 py-1 rounded bg-[#101B2D] text-white font-semibold">Update</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-xs text-slate-500">No exceptions recorded for this shipment.</p>
        @endforelse
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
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
                            <td class="px-3 py-2.5 font-medium text-[#101B2D]">{{ $item->item_name }}</td>
                            <td class="px-3 py-2.5 font-mono text-slate-500">{{ $item->sku ?? '-' }} / {{ $item->hs_code ?? '-' }}</td>
                            <td class="px-3 py-2.5">{{ $item->quantity }}</td>
                            <td class="px-3 py-2.5 font-semibold">{{ $currencyService->format($item->declared_value, $item->currency_code) }}</td>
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

    const map = L.map('shipment-map').setView(origin, 3);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const routeCoords = [origin];
    L.marker(origin).addTo(map).bindPopup('<strong>Origin:</strong> {{ e($shipment->originLocation->name) }}<br>{{ e($shipment->originLocation->city) }}, {{ e($shipment->originLocation->country) }}');

    events.forEach(pt => {
        routeCoords.push([pt.lat, pt.lng]);
        L.circleMarker([pt.lat, pt.lng], {
            radius: 7,
            color: pt.is_exception ? '#DC6262' : '#13B8A6',
            fillColor: pt.is_exception ? '#DC6262' : '#13B8A6',
            fillOpacity: 0.9
        }).addTo(map).bindPopup(`<strong>${pt.type}</strong><br>${pt.location}<br><small>${pt.time}</small><br><small>${pt.lat}, ${pt.lng}</small>`);
    });

    routeCoords.push(dest);
    L.marker(dest).addTo(map).bindPopup('<strong>Destination:</strong> {{ e($shipment->destinationLocation->name) }}<br>{{ e($shipment->destinationLocation->city) }}, {{ e($shipment->destinationLocation->country) }}');

    const polyline = L.polyline(routeCoords, { color: '#101B2D', weight: 3, dashArray: '6, 6' }).addTo(map);
    map.fitBounds(polyline.getBounds(), { padding: [35, 35] });
});
</script>
@endpush
