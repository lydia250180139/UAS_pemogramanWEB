<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'NEXTRACK') — Global Logistics & Shipment Tracking</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        display: ['Poppins', 'Inter', 'sans-serif'],
                    },
                    colors: {
                        navy: '#101B2D',
                        tealbrand: '#13B8A6',
                        bgapp: '#F4F7FA',
                        ink: '#263449',
                        warn: '#F59E0B',
                        ok: '#16A34A',
                        danger: '#DC6262',
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <style>
        body { background-color: #F4F7FA; color: #263449; font-family: 'Inter', sans-serif; }
        .fade-in-up { animation: fadeInUp 0.25s ease-out; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen antialiased">
@php
    $currentUser = auth()->user();
    $unreadNotifCount = $currentUser
        ? \App\Models\Notification::where('user_id', $currentUser->id)->whereNull('read_at')->count()
        : 0;
    $openCustomsCount = ($currentUser && $currentUser->hasRole('admin', 'operator'))
        ? \App\Models\ShipmentException::where('exception_type', 'CUSTOMS_HOLD')->where('status', '!=', 'RESOLVED')->count()
        : 0;
@endphp

<div class="flex min-h-screen">
    <!-- Sidebar -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-[#101B2D] text-slate-200 flex flex-col transition-transform duration-200 -translate-x-full lg:translate-x-0 lg:static">
        <div class="px-6 py-5 border-b border-slate-800 flex items-center justify-between">
            <a href="{{ route('landing') }}" class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-lg bg-[#13B8A6] text-[#101B2D] font-display font-bold flex items-center justify-center text-lg">N</span>
                <div>
                    <div class="font-display font-bold text-white tracking-wide text-base">NEXTRACK</div>
                    <div class="text-[11px] text-[#13B8A6] font-medium">Group A · SEA → EU</div>
                </div>
            </a>
            <button type="button" onclick="toggleSidebar()" class="lg:hidden text-slate-400 hover:text-white" aria-label="Close menu">✕</button>
        </div>

        <nav class="flex-1 px-4 py-5 space-y-1 overflow-y-auto text-sm">
            <div class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Operations</div>

            <a href="{{ route('dashboard') }}" class="flex items-center justify-between px-3 py-2.5 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-[#13B8A6]/15 text-[#13B8A6] font-semibold' : 'hover:bg-slate-800/80 text-slate-300' }}">
                <span>Dashboard</span>
            </a>

            <a href="{{ route('shipments.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-lg {{ request()->routeIs('shipments.*') ? 'bg-[#13B8A6]/15 text-[#13B8A6] font-semibold' : 'hover:bg-slate-800/80 text-slate-300' }}">
                <span>Shipments</span>
            </a>

            <a href="{{ route('shipment-costs.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-lg {{ request()->routeIs('shipment-costs.*') ? 'bg-[#13B8A6]/15 text-[#13B8A6] font-semibold' : 'hover:bg-slate-800/80 text-slate-300' }}">
                <span>Shipment Costs</span>
            </a>

            @if($currentUser && $currentUser->hasRole('admin', 'operator'))
                <a href="{{ route('exceptions.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-lg {{ request()->routeIs('exceptions.*') ? 'bg-[#13B8A6]/15 text-[#13B8A6] font-semibold' : 'hover:bg-slate-800/80 text-slate-300' }}">
                    <span>Customs &amp; Exceptions</span>
                    @if($openCustomsCount > 0)
                        <span class="px-2 py-0.5 text-xs rounded-full bg-[#DC6262] text-white font-semibold">{{ $openCustomsCount }}</span>
                    @endif
                </a>
            @endif

            <a href="{{ route('notifications.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-lg {{ request()->routeIs('notifications.*') ? 'bg-[#13B8A6]/15 text-[#13B8A6] font-semibold' : 'hover:bg-slate-800/80 text-slate-300' }}">
                <span>Notifications</span>
                @if($unreadNotifCount > 0)
                    <span class="px-2 py-0.5 text-xs rounded-full bg-[#F59E0B] text-[#101B2D] font-semibold">{{ $unreadNotifCount }}</span>
                @endif
            </a>

            @if($currentUser && $currentUser->isAdmin())
                <div class="pt-5 px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Administration</div>

                <a href="{{ route('carriers.index') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('carriers.*') ? 'bg-[#13B8A6]/15 text-[#13B8A6] font-semibold' : 'hover:bg-slate-800/80 text-slate-300' }}">
                    Carriers
                </a>
                <a href="{{ route('locations.index') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('locations.*') ? 'bg-[#13B8A6]/15 text-[#13B8A6] font-semibold' : 'hover:bg-slate-800/80 text-slate-300' }}">
                    Locations &amp; Hubs
                </a>
                <a href="{{ route('admin.users.index') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.users.*') ? 'bg-[#13B8A6]/15 text-[#13B8A6] font-semibold' : 'hover:bg-slate-800/80 text-slate-300' }}">
                    Users &amp; Roles
                </a>
                <a href="{{ route('admin.reports.index') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.reports.*') ? 'bg-[#13B8A6]/15 text-[#13B8A6] font-semibold' : 'hover:bg-slate-800/80 text-slate-300' }}">
                    KPI Reports
                </a>
                <a href="{{ route('admin.audit-logs.index') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.audit-logs.*') ? 'bg-[#13B8A6]/15 text-[#13B8A6] font-semibold' : 'hover:bg-slate-800/80 text-slate-300' }}">
                    Audit Logs
                </a>
                <a href="{{ route('admin.settings.index') }}" class="flex items-center px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.settings.*') ? 'bg-[#13B8A6]/15 text-[#13B8A6] font-semibold' : 'hover:bg-slate-800/80 text-slate-300' }}">
                    System Config
                </a>
            @endif
        </nav>

        <div class="p-4 border-t border-slate-800 text-xs text-slate-400">
            <div class="font-medium text-slate-200">{{ $currentUser?->name }}</div>
            <div class="uppercase tracking-wider text-[10px] text-[#13B8A6] mt-0.5">{{ $currentUser?->role }}</div>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Navbar -->
        <header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4 sticky top-0 z-30">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden shrink-0 p-2 rounded-lg border border-slate-200 text-[#263449] hover:bg-slate-50" aria-label="Open menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg font-display font-bold text-[#101B2D] break-words">@yield('page-title', 'NEXTRACK Control Tower')</h1>
                    <p class="text-xs text-slate-500 hidden sm:block break-words">@yield('page-subtitle', 'Southeast Asia → Europe · 12h Delay Threshold · Primary Exception: CUSTOMS_HOLD')</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <form action="{{ route('shipments.index') }}" method="GET" class="hidden md:flex items-center">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search shipment #..." class="text-sm px-3 py-1.5 rounded-l-lg border border-slate-300 focus:outline-none focus:border-[#13B8A6] w-48">
                    <button type="submit" class="px-3 py-1.5 bg-[#101B2D] text-white text-sm rounded-r-lg hover:bg-slate-800">Find</button>
                </form>

                <a href="{{ route('notifications.index') }}" class="relative p-2 rounded-lg border border-slate-200 hover:bg-slate-50 text-[#263449]" title="Notifications">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    @if($unreadNotifCount > 0)
                        <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-[#DC6262] text-white text-[10px] flex items-center justify-center font-bold">{{ $unreadNotifCount }}</span>
                    @endif
                </a>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs sm:text-sm font-medium text-[#263449] hover:bg-slate-100">
                        Sign Out
                    </button>
                </form>
            </div>
        </header>

        <main class="flex-1 min-w-0 w-full p-4 sm:p-6 space-y-6 fade-in-up overflow-x-hidden">
            @if(session('success'))
                <div class="p-4 rounded-xl bg-green-50 border border-green-200 text-green-800 text-sm font-medium flex items-center justify-between">
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm">
                    <div class="font-semibold mb-1">Please fix the following validation errors:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
    function toggleSidebar() {
        const sb = document.getElementById('sidebar');
        sb.classList.toggle('-translate-x-full');
    }
</script>
@stack('scripts')
</body>
</html>
