@extends('layouts.app')

@section('title', 'Exceptions & Customs Hold')
@section('page-title', 'Exception & Customs Hold Console')
@section('page-subtitle', 'Group A Primary Exception: CUSTOMS_HOLD · Track OPEN, INVESTIGATING, and RESOLVED cases')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-wrap items-center justify-between gap-4">
    <div>
        <div class="text-xs uppercase font-bold tracking-wider text-[#DC6262]">Active Customs Holds</div>
        <div class="text-2xl font-extrabold text-[#101B2D]">{{ $customsHoldOpenCount }} Open / Investigating</div>
    </div>

    <form action="{{ route('exceptions.index') }}" method="GET" class="flex flex-wrap gap-2 text-sm">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Shipment # or location..." class="px-3 py-2 rounded-lg border border-slate-300">
        <select name="type" class="px-3 py-2 rounded-lg border border-slate-300">
            <option value="">All Types</option>
            @foreach($exceptionTypes as $type)
                <option value="{{ $type }}" @selected(request('type') === $type)>{{ $type }}</option>
            @endforeach
        </select>
        <select name="status" class="px-3 py-2 rounded-lg border border-slate-300">
            <option value="">All Statuses</option>
            @foreach($statuses as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
            @endforeach
        </select>
        <select name="severity" class="px-3 py-2 rounded-lg border border-slate-300">
            <option value="">All Severities</option>
            @foreach($severities as $sev)
                <option value="{{ $sev }}" @selected(request('severity') === $sev)>{{ $sev }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg bg-[#101B2D] text-white font-semibold">Filter</button>
    </form>
</div>

<div class="space-y-4">
    @forelse($exceptions as $ex)
        <div class="bg-white rounded-2xl border {{ $ex->exception_type === 'CUSTOMS_HOLD' && $ex->status !== 'RESOLVED' ? 'border-red-300' : 'border-slate-200' }} shadow-sm p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('shipments.show', $ex->shipment) }}" class="font-mono font-bold text-[#101B2D] hover:text-[#13B8A6]">
                            {{ $ex->shipment->shipment_number }}
                        </a>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $ex->exception_type === 'CUSTOMS_HOLD' ? 'bg-red-100 text-[#DC6262]' : 'bg-slate-100 text-[#263449]' }}">
                            {{ $ex->exception_type }}
                        </span>
                        @include('partials.status-badge', ['status' => $ex->severity])
                        @include('partials.status-badge', ['status' => $ex->status])
                    </div>
                    <div class="text-xs text-slate-500 mt-1">
                        {{ $ex->shipment->originLocation->city }} → {{ $ex->shipment->destinationLocation->city }}
                        · Location: <strong class="text-[#263449]">{{ $ex->location_name }}</strong>
                        · Detected: {{ $ex->detected_at->format('d M Y H:i') }} UTC
                    </div>
                </div>
                <div class="text-xs text-slate-500">
                    Reported by: {{ $ex->reporter?->name ?? 'System' }}
                    @if($ex->resolved_at)
                        · Resolved: {{ $ex->resolved_at->format('d M Y H:i') }} UTC
                    @endif
                </div>
            </div>

            <p class="text-sm text-[#263449] mt-3">{{ $ex->reason }}</p>
            @if($ex->resolution_notes)
                <p class="text-xs text-[#16A34A] mt-1 font-medium">Resolution: {{ $ex->resolution_notes }}</p>
            @endif

            @if($ex->status !== 'RESOLVED')
                <form action="{{ route('exceptions.update', $ex) }}" method="POST" class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2 text-xs">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
                        <option value="OPEN" @selected($ex->status === 'OPEN')>OPEN</option>
                        <option value="INVESTIGATING" @selected($ex->status === 'INVESTIGATING')>INVESTIGATING</option>
                        <option value="RESOLVED">RESOLVED</option>
                    </select>
                    <select name="severity" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
                        @foreach($severities as $sev)
                            <option value="{{ $sev }}" @selected($ex->severity === $sev)>{{ $sev }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="resolution_notes" placeholder="Resolution / investigation notes..." class="flex-1 min-w-[200px] px-3 py-1.5 rounded-lg border border-slate-300">
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#101B2D] text-white font-semibold hover:bg-slate-800">Update Case</button>
                </form>
            @endif
        </div>
    @empty
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-slate-500 text-sm">
            No exceptions found matching your criteria.
        </div>
    @endforelse
</div>

<div>{{ $exceptions->links() }}</div>
@endsection
