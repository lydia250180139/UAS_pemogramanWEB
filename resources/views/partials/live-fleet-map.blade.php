@php
    $fleetList = $fleetTelemetry ?? [];
@endphp

<div class="bg-[#101B2D] text-white rounded-2xl border border-slate-800 shadow-lg overflow-hidden">
    <!-- Top Control Tower Header -->
    <div class="px-5 py-4 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="relative flex h-3 w-3">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#13B8A6] opacity-75"></span>
                <span class="relative inline-flex rounded-full h-3 w-3 bg-[#13B8A6]"></span>
            </span>
            <div>
                <h2 class="font-display font-bold text-sm sm:text-base text-white tracking-wide">
                    LIVE GPS FLEET CONTROL TOWER
                </h2>
                <p class="text-[11px] text-slate-400">
                    Real-time satellite AIS &amp; waypoint tracking · Southeast Asia → Europe Corridor
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-1 rounded-full bg-slate-800 text-[#13B8A6] text-xs font-mono font-semibold">
                {{ count($fleetList) }} Active Routes
            </span>
            <button type="button" id="btn-fleet-fit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-medium transition">
                Fit All Routes
            </button>
            <button type="button" id="btn-fleet-simulate" class="px-3 py-1.5 rounded-lg bg-[#13B8A6] hover:bg-teal-400 text-[#101B2D] text-xs font-bold transition flex items-center gap-1.5">
                <span id="fleet-sim-icon">▶</span>
                <span id="fleet-sim-label">Simulate Live GPS</span>
            </button>
        </div>
    </div>

    <!-- Map + Quick Fleet Selector -->
    <div class="grid grid-cols-1 lg:grid-cols-12">
        <div class="lg:col-span-9 relative">
            <div id="global-fleet-map" class="h-[22rem] sm:h-[26rem] w-full z-10"></div>
        </div>

        <div class="lg:col-span-3 border-t lg:border-t-0 lg:border-l border-slate-800 bg-slate-900/60 p-3 max-h-[26rem] overflow-y-auto space-y-2">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-1">
                Active Shipments ({{ count($fleetList) }})
            </div>
            @forelse($fleetList as $idx => $item)
                <button type="button"
                        data-fleet-idx="{{ $idx }}"
                        class="fleet-focus-btn w-full text-left p-2.5 rounded-xl bg-[#101B2D] hover:bg-slate-800 border border-slate-800 hover:border-[#13B8A6]/50 transition space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs font-bold text-[#13B8A6]">{{ $item['shipment_number'] }}</span>
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded {{ $item['has_customs_hold'] ? 'bg-[#DC6262]/20 text-[#DC6262]' : ($item['progress_percent'] >= 100 ? 'bg-green-500/20 text-green-400' : 'bg-[#13B8A6]/20 text-[#13B8A6]') }}">
                            {{ $item['progress_percent'] }}%
                        </span>
                    </div>
                    <div class="text-[11px] text-slate-300 truncate">
                        {{ $item['origin']['city'] }} → {{ $item['destination']['city'] }}
                    </div>
                    <div class="w-full bg-slate-800 rounded-full h-1.5 overflow-hidden">
                        <div class="h-1.5 rounded-full {{ $item['has_customs_hold'] ? 'bg-[#DC6262]' : 'bg-[#13B8A6]' }}" style="width: {{ $item['progress_percent'] }}%"></div>
                    </div>
                    <div class="flex items-center justify-between text-[10px] text-slate-400 font-mono">
                        <span>{{ number_format($item['current_position']['latitude'], 2) }}°, {{ number_format($item['current_position']['longitude'], 2) }}°</span>
                        <span>{{ $item['navigation']['speed_knots'] }} kts</span>
                    </div>
                </button>
            @empty
                <div class="text-xs text-slate-500 p-3 text-center">No active shipments to display on map.</div>
            @endforelse
        </div>
    </div>
</div>

@push('styles')
<style>
.fleet-radar {
    position: relative;
    width: 28px;
    height: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.fleet-radar-ring {
    position: absolute;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: rgba(19, 184, 166, 0.45);
    animation: fleet-ping 2.2s cubic-bezier(0, 0, 0.2, 1) infinite;
}
.fleet-radar-ring-hold {
    background: rgba(220, 98, 98, 0.5) !important;
}
.fleet-radar-dot {
    position: relative;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    background: #101B2D;
    border: 2.5px solid #13B8A6;
    box-shadow: 0 0 8px rgba(19, 184, 166, 0.9);
}
.fleet-radar-dot-hold {
    border-color: #DC6262 !important;
    box-shadow: 0 0 8px rgba(220, 98, 98, 0.9) !important;
}
@keyframes fleet-ping {
    0% { transform: scale(0.5); opacity: 1; }
    100% { transform: scale(2.4); opacity: 0; }
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const fleetData = @json($fleetList);
    const mapEl = document.getElementById('global-fleet-map');
    if (!mapEl) return;

    const map = L.map('global-fleet-map', {
        zoomControl: true,
        scrollWheelZoom: false
    }).setView([22.0, 52.0], 3);

    // Clean OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap contributors | NEXTRACK GPS'
    }).addTo(map);

    const bounds = [];
    const fleetLayers = [];

    fleetData.forEach((item, idx) => {
        const origin = [item.origin.latitude, item.origin.longitude];
        const dest = [item.destination.latitude, item.destination.longitude];
        const arc = (item.route_arc && item.route_arc.length > 0) ? item.route_arc : [origin, dest];
        const isHold = item.has_customs_hold;
        const color = isHold ? '#DC6262' : (item.progress_percent >= 100 ? '#16A34A' : '#13B8A6');

        bounds.push(origin, dest);

        // Origin & Dest tiny pins
        L.circleMarker(origin, { radius: 4, color: '#16A34A', fillColor: '#16A34A', fillOpacity: 1 })
            .addTo(map).bindTooltip(`${item.origin.city} (Origin)`);
        L.circleMarker(dest, { radius: 4, color: '#101B2D', fillColor: '#101B2D', fillOpacity: 1 })
            .addTo(map).bindTooltip(`${item.destination.city} (Dest)`);

        // Full arc (dashed)
        L.polyline(arc, { color: '#64748B', weight: 2, dashArray: '5, 5', opacity: 0.55 }).addTo(map);

        // Traveled arc (solid)
        const progressIdx = Math.floor((item.progress_percent / 100) * (arc.length - 1));
        const traveled = arc.slice(0, progressIdx + 1);
        if (traveled.length > 1) {
            L.polyline(traveled, { color: color, weight: 3, opacity: 0.9 }).addTo(map);
        }

        // Live pulsing marker
        const icon = L.divIcon({
            className: 'fleet-gps-icon',
            html: `<div class="fleet-radar">
                ${item.is_active ? `<div class="fleet-radar-ring ${isHold ? 'fleet-radar-ring-hold' : ''}"></div>` : ''}
                <div class="fleet-radar-dot ${isHold ? 'fleet-radar-dot-hold' : ''}" style="border-color:${color};"></div>
            </div>`,
            iconSize: [28, 28],
            iconAnchor: [14, 14]
        });

        const pos = [item.current_position.latitude, item.current_position.longitude];
        const marker = L.marker(pos, { icon, zIndexOffset: 500 + idx }).addTo(map);

        const buildPopup = (lat, lng, pct) => `
            <div style="font-size:12px;min-width:190px;">
                <div style="font-weight:bold;color:#101B2D;font-family:monospace;">${item.shipment_number}</div>
                <div style="font-size:11px;color:${color};font-weight:700;margin-top:2px;">${item.signal_status}</div>
                <div style="margin-top:4px;color:#263449;">${item.origin.city} → ${item.destination.city}</div>
                <div style="font-size:11px;color:#64748B;margin-top:2px;">
                    GPS: <span style="font-family:monospace;">${lat.toFixed(4)}°, ${lng.toFixed(4)}°</span><br>
                    Progress: <strong>${pct}%</strong> · ${item.navigation.speed_knots} kts
                </div>
                <a href="${item.detail_url}" style="display:inline-block;margin-top:6px;padding:3px 8px;background:#101B2D;color:#13B8A6;border-radius:4px;font-size:11px;font-weight:bold;text-decoration:none;">
                    Open Live Map →
                </a>
            </div>
        `;

        marker.bindPopup(buildPopup(pos[0], pos[1], item.progress_percent));

        fleetLayers.push({
            item,
            arc,
            marker,
            step: progressIdx,
            buildPopup
        });
    });

    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [35, 35] });
    }

    // Focus buttons on sidebar list
    document.querySelectorAll('.fleet-focus-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const idx = parseInt(btn.getAttribute('data-fleet-idx'), 10);
            const target = fleetLayers[idx];
            if (target) {
                map.flyTo(target.marker.getLatLng(), 5, { duration: 1.0 });
                target.marker.openPopup();
            }
        });
    });

    document.getElementById('btn-fleet-fit')?.addEventListener('click', () => {
        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [35, 35] });
        }
    });

    // Fleet-wide Live GPS Simulation
    let fleetSim = null;
    const simBtn = document.getElementById('btn-fleet-simulate');
    const simIcon = document.getElementById('fleet-sim-icon');
    const simLabel = document.getElementById('fleet-sim-label');

    simBtn?.addEventListener('click', () => {
        if (fleetSim) {
            clearInterval(fleetSim);
            fleetSim = null;
            simIcon.textContent = '▶';
            simLabel.textContent = 'Simulate Live GPS';
            return;
        }
        simIcon.textContent = '⏸';
        simLabel.textContent = 'Pause GPS';

        fleetSim = setInterval(() => {
            fleetLayers.forEach(layer => {
                if (!layer.item.is_active || layer.item.has_customs_hold) return;
                layer.step++;
                if (layer.step >= layer.arc.length) layer.step = 0;
                const pt = layer.arc[layer.step];
                layer.marker.setLatLng(pt);
                const pct = Math.round((layer.step / (layer.arc.length - 1)) * 100);
                layer.marker.setPopupContent(layer.buildPopup(pt[0], pt[1], pct));
            });
        }, 1200);
    });
});
</script>
@endpush
