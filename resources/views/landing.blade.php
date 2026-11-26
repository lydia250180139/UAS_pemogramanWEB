<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEXTRACK — Global Logistics & Shipment Tracking</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F4F7FA; color: #263449; }
        h1, h2, h3, .font-display { font-family: 'Poppins', sans-serif; }
    </style>
    @stack('styles')
</head>
<body class="antialiased">
    <!-- Top Public Navigation -->
    <header class="bg-[#101B2D] text-white border-b border-slate-800 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('landing') }}" class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-lg bg-[#13B8A6] text-[#101B2D] font-display font-extrabold flex items-center justify-center text-lg">N</span>
                <div>
                    <div class="font-display font-bold tracking-wide text-lg leading-none">NEXTRACK</div>
                    <div class="text-[11px] text-[#13B8A6]">Global Logistics · Group A</div>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-7 text-sm text-slate-300">
                <a href="#track" class="hover:text-[#13B8A6] transition">Track Shipment</a>
                <a href="#features" class="hover:text-[#13B8A6] transition">Capabilities</a>
                <a href="#workflow" class="hover:text-[#13B8A6] transition">How It Works</a>
                <a href="#metrics" class="hover:text-[#13B8A6] transition">Live Network</a>
            </nav>

            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-lg bg-[#13B8A6] text-[#101B2D] font-semibold text-sm hover:bg-teal-400 transition">
                        Open Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-3.5 py-2 rounded-lg border border-slate-700 text-sm font-medium text-slate-200 hover:bg-slate-800 transition">
                        Sign In
                    </a>
                    <a href="{{ route('register') }}" class="px-4 py-2 rounded-lg bg-[#13B8A6] text-[#101B2D] font-semibold text-sm hover:bg-teal-400 transition">
                        Get Started
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section id="track" class="bg-[#101B2D] text-white relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-20 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-7 space-y-6">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#13B8A6]/15 border border-[#13B8A6]/30 text-[#13B8A6] text-xs font-semibold">
                    <span>Southeast Asia → Europe Corridor</span>
                    <span>•</span>
                    <span>12h Delay Threshold</span>
                    <span>•</span>
                    <span>Customs Hold Visibility</span>
                </div>

                <h1 class="text-3xl sm:text-5xl font-extrabold leading-tight tracking-tight">
                    Track Every Shipment, <span class="text-[#13B8A6]">Anywhere in the World.</span>
                </h1>

                <p class="text-slate-300 text-base sm:text-lg max-w-2xl leading-relaxed">
                    NEXTRACK centralizes international freight visibility between Southeast Asia and Europe — uniting milestone validation, interactive OpenStreetMap routes, 12-hour delay detection, and Customs Hold resolution.
                </p>

                <!-- Public Tracking Form -->
                <form action="{{ route('landing') }}#tracking-result" method="GET" class="bg-white/5 border border-slate-700 p-2 rounded-2xl flex flex-col sm:flex-row gap-2 max-w-xl backdrop-blur">
                    <input type="text" name="tracking_number" value="{{ $trackingQuery }}" required
                           placeholder="Enter shipment number (e.g. NXT-202611-0001)"
                           class="flex-1 px-4 py-3 rounded-xl bg-white text-[#101B2D] text-sm font-medium placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#13B8A6]">
                    <button type="submit" class="px-6 py-3 rounded-xl bg-[#13B8A6] hover:bg-teal-400 text-[#101B2D] font-bold text-sm transition whitespace-nowrap">
                        Track Shipment
                    </button>
                </form>

                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-400">
                    <span>Try live routes:</span>
                    <a href="{{ route('landing', ['tracking_number' => 'NXT-202611-0001']) }}#tracking-result" class="px-2.5 py-1 rounded-md bg-slate-800 hover:bg-slate-700 text-[#13B8A6] font-mono">NXT-202611-0001 (Customs Hold)</a>
                    <a href="{{ route('landing', ['tracking_number' => 'NXT-202611-0002']) }}#tracking-result" class="px-2.5 py-1 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 font-mono">NXT-202611-0002 (Delivered)</a>
                    <a href="{{ route('landing', ['tracking_number' => 'NXT-202611-0003']) }}#tracking-result" class="px-2.5 py-1 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 font-mono">NXT-202611-0003 (In Transit)</a>
                </div>
            </div>

            <!-- Illustrations: Container Ship, Cargo Aircraft & Shipping Container -->
            <div class="lg:col-span-5 grid grid-cols-1 gap-4">
                <div class="rounded-2xl bg-slate-900/80 border border-slate-800 p-5 shadow-xl">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[#13B8A6]">Multimodal Freight Network</span>
                        <span class="text-xs text-slate-400">SEA → EU</span>
                    </div>
                    <div class="grid grid-cols-3 gap-3 text-center">
                        <!-- Cargo Vessel SVG -->
                        <div class="p-3 rounded-xl bg-[#101B2D] border border-slate-800">
                            <svg class="w-12 h-12 mx-auto text-[#13B8A6]" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="16" y="18" width="12" height="10" rx="1"/>
                                <rect x="30" y="18" width="12" height="10" rx="1"/>
                                <rect x="23" y="10" width="12" height="8" rx="1"/>
                                <path d="M8 32h48l-6 14H14L8 32z"/>
                                <path d="M6 50c4 3 8 3 12 0s8-3 12 0 8 3 12 0 8-3 12 0"/>
                            </svg>
                            <div class="text-xs font-semibold mt-2 text-white">Ocean Vessel</div>
                            <div class="text-[11px] text-slate-400">Jakarta · Rotterdam</div>
                        </div>
                        <!-- Cargo Plane SVG -->
                        <div class="p-3 rounded-xl bg-[#101B2D] border border-slate-800">
                            <svg class="w-12 h-12 mx-auto text-[#F59E0B]" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M8 34l16-4 14-18h6l-6 18 14-2 4-6h4l-3 10 3 10h-4l-4-6-14-2 6 18h-6L24 34 8 34z"/>
                            </svg>
                            <div class="text-xs font-semibold mt-2 text-white">Air Freight</div>
                            <div class="text-[11px] text-slate-400">KL · Paris Roissy</div>
                        </div>
                        <!-- Intermodal Container SVG -->
                        <div class="p-3 rounded-xl bg-[#101B2D] border border-slate-800">
                            <svg class="w-12 h-12 mx-auto text-sky-400" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="8" y="18" width="48" height="28" rx="2"/>
                                <line x1="18" y1="22" x2="18" y2="42"/>
                                <line x1="27" y1="22" x2="27" y2="42"/>
                                <line x1="37" y1="22" x2="37" y2="42"/>
                                <line x1="46" y1="22" x2="46" y2="42"/>
                            </svg>
                            <div class="text-xs font-semibold mt-2 text-white">FCL Container</div>
                            <div class="text-[11px] text-slate-400">Customs Monitored</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Public Tracking Result (Sanitized: Zero Customer PII) -->
    @if($trackingQuery !== '')
        <section id="tracking-result" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            @if($trackingNotFound)
                <div class="bg-white rounded-2xl border border-red-200 p-6 shadow-sm">
                    <h2 class="text-lg font-bold text-[#DC6262]">Shipment "{{ $trackingQuery }}" Not Found</h2>
                    <p class="text-sm text-slate-600 mt-1">Verify your tracking number (format: <span class="font-mono">NXT-YYYYMM-XXXX</span>) and try again.</p>
                </div>
            @elseif($trackedShipment)
                <div class="bg-white rounded-2xl border border-slate-200 shadow-lg overflow-hidden">
                    <div class="bg-[#101B2D] text-white px-6 py-5 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="text-xs uppercase tracking-wider text-[#13B8A6] font-semibold">Public Shipment Tracking Summary</div>
                            <h2 class="text-2xl font-bold font-mono mt-0.5">{{ $trackedShipment->shipment_number }}</h2>
                            <div class="text-sm text-slate-300 mt-1">
                                {{ $trackedShipment->originLocation->city }}, {{ $trackedShipment->originLocation->country }}
                                → {{ $trackedShipment->destinationLocation->city }}, {{ $trackedShipment->destinationLocation->country }}
                                · Carrier: {{ $trackedShipment->carrier->name }}
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            @include('partials.status-badge', ['status' => $trackedShipment->current_status])
                            @if($trackedShipment->is_delayed)
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#DC6262] text-white">
                                    DELAYED (+{{ number_format($trackedShipment->delay_hours, 1) }}h)
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="p-6 grid grid-cols-1 lg:grid-cols-12 gap-6">
                        <div class="lg:col-span-7 space-y-4">
                            <!-- Live GPS Telemetry Card -->
                            @if($telemetry)
                            <div class="bg-[#101B2D] text-white rounded-xl p-4 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="relative flex h-3 w-3">
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#13B8A6] opacity-75"></span>
                                            <span class="relative inline-flex rounded-full h-3 w-3 {{ $telemetry['has_customs_hold'] ? 'bg-[#DC6262]' : 'bg-[#13B8A6]' }}"></span>
                                        </span>
                                        <span class="text-xs font-bold uppercase tracking-wider text-[#13B8A6]">
                                            {{ $telemetry['signal_status'] }}
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-slate-300 font-mono">
                                        {{ $telemetry['navigation']['speed_knots'] }} kts · Heading {{ $telemetry['navigation']['heading_compass'] }}
                                    </div>
                                </div>

                                <!-- Progress Bar -->
                                <div>
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <span class="font-medium text-slate-300">
                                            Voyage Progress: <strong class="text-white">{{ $telemetry['progress_percent'] }}%</strong>
                                        </span>
                                        <span class="text-[11px] text-[#13B8A6] font-mono">
                                            {{ number_format($telemetry['navigation']['traveled_km']) }} / {{ number_format($telemetry['navigation']['total_distance_km']) }} km
                                        </span>
                                    </div>
                                    <div class="w-full bg-slate-800 rounded-full h-2 overflow-hidden">
                                        <div class="h-2 rounded-full {{ $telemetry['has_customs_hold'] ? 'bg-[#DC6262]' : 'bg-[#13B8A6]' }}" style="width: {{ $telemetry['progress_percent'] }}%"></div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-800 text-[11px]">
                                    <div>
                                        <span class="text-slate-400">Live Position:</span>
                                        <div class="font-mono text-[#13B8A6] font-semibold">{{ $telemetry['current_position']['latitude'] }}°, {{ $telemetry['current_position']['longitude'] }}°</div>
                                    </div>
                                    <div>
                                        <span class="text-slate-400">Sector / Waters:</span>
                                        <div class="text-slate-200 truncate font-medium">{{ $telemetry['current_position']['location_name'] }}</div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between pt-1">
                                    <button type="button" id="btn-public-center-cargo" class="px-2.5 py-1 rounded bg-[#13B8A6] hover:bg-teal-400 text-[#101B2D] font-bold text-[11px] transition">
                                        🎯 Center on Vessel
                                    </button>
                                    <button type="button" id="btn-public-fit-route" class="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 text-[11px] transition">
                                        Fit Entire Route
                                    </button>
                                </div>
                            </div>
                            @endif

                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-sm">
                                <div class="p-3 rounded-xl bg-[#F4F7FA] border border-slate-200">
                                    <div class="text-xs text-slate-500">Expected Arrival (UTC)</div>
                                    <div class="font-semibold mt-0.5">{{ $trackedShipment->expected_arrival?->format('d M Y, H:i') }}</div>
                                </div>
                                <div class="p-3 rounded-xl bg-[#F4F7FA] border border-slate-200">
                                    <div class="text-xs text-slate-500">Current ETA (UTC)</div>
                                    <div class="font-semibold mt-0.5">{{ ($trackedShipment->actual_arrival ?? $trackedShipment->estimated_arrival)?->format('d M Y, H:i') }}</div>
                                </div>
                                <div class="p-3 rounded-xl bg-[#F4F7FA] border border-slate-200">
                                    <div class="text-xs text-slate-500">Active Exceptions</div>
                                    <div class="font-semibold mt-0.5">{{ $trackedShipment->exceptions->where('status', '!=', 'RESOLVED')->count() }} Open</div>
                                </div>
                            </div>

                            <div id="public-tracking-map" class="h-80 rounded-xl border border-slate-200 z-10"></div>

                            <p class="text-xs text-slate-500">
                                Note: Customer personal details and commercial cargo values are omitted from public tracking for privacy protection.
                            </p>
                        </div>

                        <div class="lg:col-span-5">
                            <h3 class="font-bold text-sm uppercase tracking-wider text-slate-500 mb-3">Chronological Tracking Timeline</h3>
                            <div class="space-y-4 border-l-2 border-slate-200 pl-4">
                                @foreach($trackedShipment->trackingEvents as $event)
                                    <div class="relative">
                                        <span class="absolute -left-[21px] top-1.5 w-3 h-3 rounded-full {{ $event->is_exception ? 'bg-[#DC6262]' : 'bg-[#13B8A6]' }} ring-4 ring-white"></span>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-bold text-[#101B2D]">{{ str_replace('_', ' ', $event->event_type) }}</span>
                                            <span class="text-[11px] text-slate-500">{{ $event->event_time->format('d M Y H:i') }} UTC</span>
                                        </div>
                                        <div class="text-xs font-medium text-[#13B8A6]">{{ $event->location_name }}</div>
                                        <p class="text-xs text-slate-600 mt-0.5">{{ $event->description }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </section>
    @endif

    <!-- Live Service Metrics -->
    <section id="metrics" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Shipments Tracked</div>
                <div class="text-3xl font-extrabold text-[#101B2D] mt-2">{{ $stats['kpis']['total_shipments'] }}</div>
                <div class="text-xs text-[#13B8A6] mt-1 font-medium">Database-backed live count</div>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">On-Time Delivery Rate</div>
                <div class="text-3xl font-extrabold text-[#16A34A] mt-2">{{ number_format($stats['kpis']['on_time_delivery_rate'], 1) }}%</div>
                <div class="text-xs text-slate-500 mt-1">{{ $stats['kpis']['on_time_delivered'] }}/{{ $stats['kpis']['delivered'] }} delivered on time</div>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Partner Carriers</div>
                <div class="text-3xl font-extrabold text-[#101B2D] mt-2">{{ $carrierCount }}</div>
                <div class="text-xs text-slate-500 mt-1">Ocean &amp; multimodal lines</div>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Active Global Hubs</div>
                <div class="text-3xl font-extrabold text-[#101B2D] mt-2">{{ $locationCount }}</div>
                <div class="text-xs text-slate-500 mt-1">Southeast Asia &amp; Europe</div>
            </div>
        </div>

        <div class="mt-8">
            @include('partials.live-fleet-map')
        </div>
    </section>

    <!-- Core Features -->
    <section id="features" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="text-center max-w-2xl mx-auto mb-10">
            <h2 class="text-2xl sm:text-3xl font-bold text-[#101B2D]">Engineered for Southeast Asia → Europe Logistics</h2>
            <p class="text-slate-600 text-sm sm:text-base mt-2">Deterministic business rules, multi-currency precision, and full exception accountability.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <div class="w-10 h-10 rounded-xl bg-[#13B8A6]/15 text-[#13B8A6] flex items-center justify-center font-bold mb-4">01</div>
                <h3 class="font-bold text-lg text-[#101B2D]">12-Hour Delay Detection</h3>
                <p class="text-sm text-slate-600 mt-2">Backend ETA engine automatically computes delay duration, assigns LOW/MEDIUM/HIGH severity, and flags Group A 12h breaches.</p>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <div class="w-10 h-10 rounded-xl bg-[#DC6262]/15 text-[#DC6262] flex items-center justify-center font-bold mb-4">02</div>
                <h3 class="font-bold text-lg text-[#101B2D]">Customs Hold Management</h3>
                <p class="text-sm text-slate-600 mt-2">Track CUSTOMS_HOLD events across European border gates from OPEN to INVESTIGATING and RESOLVED with audit trails.</p>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <div class="w-10 h-10 rounded-xl bg-[#101B2D]/10 text-[#101B2D] flex items-center justify-center font-bold mb-4">03</div>
                <h3 class="font-bold text-lg text-[#101B2D]">Multi-Currency Compliance</h3>
                <p class="text-sm text-slate-600 mt-2">Native IDR, SGD, MYR, THB, VND, PHP, EUR, GBP, CHF, and USD currency codes stored per shipment without silent conversions.</p>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section id="workflow" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <h2 class="text-xl sm:text-2xl font-bold text-[#101B2D] mb-6">Validated Shipment Lifecycle</h2>
            <div class="grid grid-cols-1 sm:grid-cols-5 gap-4">
                @foreach(['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $idx => $step)
                    <div class="p-4 rounded-xl bg-[#F4F7FA] border border-slate-200">
                        <div class="text-xs font-bold text-[#13B8A6]">STEP 0{{ $idx + 1 }}</div>
                        <div class="font-bold text-[#101B2D] mt-1">{{ str_replace('_', ' ', $step) }}</div>
                        <div class="text-xs text-slate-500 mt-1">
                            {{ match($step) {
                                'CREATED' => 'Order registered with currency & cargo specs',
                                'BOOKED' => 'Carrier space allocated & confirmed',
                                'PICKED_UP' => 'Container collected from origin warehouse',
                                'IN_TRANSIT' => 'Ocean/air corridor checkpoints & customs watch',
                                'DELIVERED' => 'Terminal milestone & On-Time KPI recorded',
                            } }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-[#101B2D] text-slate-400 border-t border-slate-800 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
            <div>
                <span class="text-white font-bold">NEXTRACK</span> — "Track Every Shipment, Anywhere in the World."
            </div>
            <div>Web Programming 2 · Group A (Southeast Asia → Europe · 12h Delay Threshold)</div>
        </div>
    </footer>

    @if($trackedShipment)
        @php
            $mapPoints = $trackedShipment->trackingEvents
                ->filter(fn($e) => $e->latitude !== null && $e->longitude !== null)
                ->map(fn($e) => [
                    'lat' => (float) $e->latitude,
                    'lng' => (float) $e->longitude,
                    'label' => $e->event_type,
                    'location' => $e->location_name,
                    'time' => $e->event_time->format('d M Y H:i').' UTC',
                    'is_exception' => (bool) $e->is_exception,
                ])->values();
        @endphp
        <style>
            .radar-beacon {
                position: relative;
                width: 36px;
                height: 36px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .radar-ring {
                position: absolute;
                width: 100%;
                height: 100%;
                border-radius: 50%;
                background-color: rgba(19, 184, 166, 0.45);
                animation: radar-ping 2s cubic-bezier(0, 0, 0.2, 1) infinite;
            }
            .radar-ring-delayed {
                background-color: rgba(220, 98, 98, 0.45) !important;
            }
            .radar-core {
                position: relative;
                width: 22px;
                height: 22px;
                border-radius: 50%;
                background: #101B2D;
                border: 2px solid #13B8A6;
                display: flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 0 10px rgba(19, 184, 166, 0.8);
                color: #13B8A6;
            }
            .radar-core-delayed {
                border-color: #DC6262 !important;
                box-shadow: 0 0 10px rgba(220, 98, 98, 0.8) !important;
                color: #DC6262 !important;
            }
            @keyframes radar-ping {
                0% { transform: scale(0.5); opacity: 1; }
                100% { transform: scale(2.6); opacity: 0; }
            }
        </style>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const origin = [{{ (float) $trackedShipment->originLocation->latitude }}, {{ (float) $trackedShipment->originLocation->longitude }}];
                const dest = [{{ (float) $trackedShipment->destinationLocation->latitude }}, {{ (float) $trackedShipment->destinationLocation->longitude }}];
                const events = @json($mapPoints);
                const telemetry = @json($telemetry);
                const routeArc = (telemetry && telemetry.route_arc) ? telemetry.route_arc : [];

                const map = L.map('public-tracking-map').setView(origin, 3);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 18,
                    attribution: '&copy; OpenStreetMap contributors | Nextrack Satellite GPS'
                }).addTo(map);

                // Origin & Destination Markers
                L.marker(origin).addTo(map).bindPopup('<strong>Origin:</strong> {{ e($trackedShipment->originLocation->name) }}<br>{{ e($trackedShipment->originLocation->city) }}, {{ e($trackedShipment->originLocation->country) }}');
                L.marker(dest).addTo(map).bindPopup('<strong>Destination:</strong> {{ e($trackedShipment->destinationLocation->name) }}<br>{{ e($trackedShipment->destinationLocation->city) }}, {{ e($trackedShipment->destinationLocation->country) }}');

                // Checkpoint markers
                events.forEach(pt => {
                    L.circleMarker([pt.lat, pt.lng], {
                        radius: pt.is_exception ? 8 : 6,
                        color: pt.is_exception ? '#DC6262' : '#13B8A6',
                        fillColor: pt.is_exception ? '#DC6262' : '#13B8A6',
                        fillOpacity: 0.95,
                        weight: 2
                    }).addTo(map).bindPopup(`<strong>${pt.label}</strong><br>${pt.location}<br><small>${pt.time}</small>`);
                });

                // Arc Route
                const arcPoints = routeArc.length > 0 ? routeArc : [origin, dest];
                const fullPolyline = L.polyline(arcPoints, { color: '#64748B', weight: 3, dashArray: '6, 6', opacity: 0.7 }).addTo(map);

                if (telemetry) {
                    const isAir = telemetry.transport_mode === 'AIR';
                    const isHold = telemetry.has_customs_hold;
                    const vesselSvg = isAir
                        ? `<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>`
                        : `<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M20 21c-1.39 0-2.78-.47-4-1.32-2.44 1.71-5.56 1.71-8 0C6.78 20.53 5.39 21 4 21H2v2h2c1.38 0 2.74-.35 4-.99 2.52 1.29 5.48 1.29 8 0 1.26.65 2.62.99 4 .99h2v-2h-2zM3.95 19H4c1.6 0 3.02-.88 4-2 .98 1.12 2.4 2 4 2s3.02-.88 4-2c.98 1.12 2.4 2 4 2h.05l1.89-6.68c.08-.26.06-.54-.06-.78s-.34-.42-.6-.46L20 13V6c0-1.1-.9-2-2-2h-3V1h-2v3h-2V1H9v3H6c-1.1 0-2 .9-2 2v7l-1.28.18c-.26.04-.48.22-.6.46s-.14.52-.06.78L3.95 19z"/></svg>`;

                    const liveGpsIcon = L.divIcon({
                        className: 'public-gps-marker',
                        html: `
                            <div class="radar-beacon">
                                <div class="radar-ring ${isHold ? 'radar-ring-delayed' : ''}"></div>
                                <div class="radar-core ${isHold ? 'radar-core-delayed' : ''}">${vesselSvg}</div>
                            </div>
                        `,
                        iconSize: [36, 36],
                        iconAnchor: [18, 18]
                    });

                    const livePos = [telemetry.current_position.latitude, telemetry.current_position.longitude];
                    const liveMarker = L.marker(livePos, { icon: liveGpsIcon, zIndexOffset: 1000 }).addTo(map);

                    liveMarker.bindPopup(`
                        <div style="font-size:12px;">
                            <strong style="color:${isHold ? '#DC6262' : '#13B8A6'};">${telemetry.signal_status}</strong><br>
                            <span>${telemetry.current_position.location_name}</span><br>
                            <small class="font-mono text-slate-500">${livePos[0].toFixed(4)}°, ${livePos[1].toFixed(4)}°</small><br>
                            <div style="margin-top:4px;font-weight:600;">Speed: ${telemetry.navigation.speed_knots} kts · Course: ${telemetry.navigation.heading_compass}</div>
                            <div style="margin-top:2px;">Progress: <strong>${telemetry.progress_percent}%</strong></div>
                        </div>
                    `).openPopup();

                    // Traveled colored line
                    const progressIdx = Math.floor((telemetry.progress_percent / 100) * (arcPoints.length - 1));
                    const traveled = arcPoints.slice(0, progressIdx + 1);
                    if (traveled.length > 1) {
                        L.polyline(traveled, { color: isHold ? '#DC6262' : '#13B8A6', weight: 4, opacity: 0.95 }).addTo(map);
                    }

                    const btnCenter = document.getElementById('btn-public-center-cargo');
                    if (btnCenter) {
                        btnCenter.addEventListener('click', () => {
                            map.flyTo(liveMarker.getLatLng(), 5, { duration: 1.2 });
                            liveMarker.openPopup();
                        });
                    }

                    const btnFit = document.getElementById('btn-public-fit-route');
                    if (btnFit) {
                        btnFit.addEventListener('click', () => {
                            map.fitBounds(fullPolyline.getBounds(), { padding: [35, 35] });
                        });
                    }
                }

                map.fitBounds(fullPolyline.getBounds(), { padding: [35, 35] });
            });
        </script>
    @endif
    @stack('scripts')
</body>
</html>
