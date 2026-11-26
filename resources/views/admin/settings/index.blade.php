@extends('layouts.app')

@section('title', 'System Configuration')
@section('page-title', 'NEXTRACK Group A System Configuration')
@section('page-subtitle', 'Manage configurable Group A delay threshold and inspect operational rules')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
        <h2 class="font-bold text-base text-[#101B2D]">Delay Threshold Parameter</h2>
        <p class="text-xs text-slate-600">
            Group A mandatory default threshold is <strong>12 hours</strong>. Shipments whose ETA or actual arrival exceeds Expected Arrival by this threshold or more are automatically flagged as <code>DELAYED</code>.
        </p>

        @php $thresholdSetting = $settings->firstWhere('key', 'delay_threshold_hours'); @endphp
        <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-4 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Delay Threshold (Hours)</label>
                <input type="number" step="0.5" min="1" max="72" name="delay_threshold_hours" value="{{ $thresholdSetting?->value ?? $groupConfig['delay_threshold_hours'] }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <button type="submit" class="px-5 py-2 rounded-lg bg-[#101B2D] text-white font-semibold hover:bg-slate-800">Update Threshold</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-3 text-xs">
        <h2 class="font-bold text-base text-[#101B2D]">Active Group A Specification</h2>
        <div class="flex justify-between py-2 border-b border-slate-100"><span class="text-slate-500">Scenario Group</span><span class="font-bold">{{ $groupConfig['brand']['group'] }}</span></div>
        <div class="flex justify-between py-2 border-b border-slate-100"><span class="text-slate-500">Corridor</span><span class="font-bold">{{ $groupConfig['brand']['corridor'] }}</span></div>
        <div class="flex justify-between py-2 border-b border-slate-100"><span class="text-slate-500">Primary Exception</span><span class="font-bold text-[#DC6262]">{{ $groupConfig['primary_exception'] }}</span></div>
        <div class="flex justify-between py-2 border-b border-slate-100"><span class="text-slate-500">Primary KPI</span><span class="font-bold text-[#13B8A6]">{{ $groupConfig['primary_kpi'] }}</span></div>
        <div class="flex justify-between py-2"><span class="text-slate-500">Severity Rules</span><span class="font-semibold">LOW: 0–6h · MEDIUM: &gt;6–24h · HIGH: &gt;24h</span></div>
    </div>
</div>
@endsection
