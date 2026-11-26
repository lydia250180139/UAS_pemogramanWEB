@extends('layouts.app')

@section('title', 'Audit Logs')
@section('page-title', 'System Audit Trail')
@section('page-subtitle', 'Immutable record of user authentication, shipment mutations, status transitions, and exceptions')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
    <form action="{{ route('admin.audit-logs.index') }}" method="GET" class="flex flex-wrap gap-2 text-sm mb-4">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search description..." class="px-3 py-2 rounded-lg border border-slate-300">
        <select name="action" class="px-3 py-2 rounded-lg border border-slate-300">
            <option value="">All Actions</option>
            @foreach($actions as $act)
                <option value="{{ $act }}" @selected(request('action') === $act)>{{ $act }}</option>
            @endforeach
        </select>
        <select name="entity_type" class="px-3 py-2 rounded-lg border border-slate-300">
            <option value="">All Entities</option>
            @foreach($entityTypes as $et)
                <option value="{{ $et }}" @selected(request('entity_type') === $et)>{{ $et }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg bg-[#101B2D] text-white font-semibold">Filter</button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-[#F4F7FA] uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Timestamp (UTC)</th>
                    <th class="px-4 py-3">Actor</th>
                    <th class="px-4 py-3">Action</th>
                    <th class="px-4 py-3">Entity</th>
                    <th class="px-4 py-3">Description</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($logs as $log)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap font-mono text-slate-500">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                        <td class="px-4 py-3 font-medium text-[#101B2D]">{{ $log->user?->email ?? 'System' }}</td>
                        <td class="px-4 py-3 font-mono font-bold text-[#13B8A6]">{{ $log->action }}</td>
                        <td class="px-4 py-3">{{ $log->entity_type }} #{{ $log->entity_id ?? '-' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $log->description }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</div>
@endsection
