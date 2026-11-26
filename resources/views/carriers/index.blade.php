@extends('layouts.app')

@section('title', 'Carriers')
@section('page-title', 'Carrier Management')
@section('page-subtitle', 'Manage international ocean and air freight partners')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <h2 class="font-bold text-base text-[#101B2D] mb-4">Add New Carrier</h2>
        <form action="{{ route('carriers.store') }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Carrier Name *" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="code" value="{{ old('code') }}" required placeholder="Carrier Code (e.g. ONE-LINE) *" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="contact_person" value="{{ old('contact_person') }}" placeholder="Contact Person" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="Phone" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            <textarea name="address" rows="2" placeholder="Headquarters Address" class="w-full px-3 py-2 rounded-lg border border-slate-300">{{ old('address') }}</textarea>
            <select name="status" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                <option value="ACTIVE">ACTIVE</option>
                <option value="INACTIVE">INACTIVE</option>
            </select>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-[#101B2D] text-white font-semibold hover:bg-slate-800">Add Carrier</button>
        </form>
    </div>

    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F4F7FA] text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Carrier</th>
                        <th class="px-4 py-3">Contact</th>
                        <th class="px-4 py-3">Shipments</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($carriers as $carrier)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-bold text-[#101B2D]">{{ $carrier->name }}</div>
                                <div class="text-xs font-mono text-[#13B8A6]">{{ $carrier->code }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div>{{ $carrier->contact_person ?? '-' }}</div>
                                <div class="text-slate-500">{{ $carrier->email }} · {{ $carrier->phone }}</div>
                            </td>
                            <td class="px-4 py-3 font-semibold">{{ $carrier->shipments_count }}</td>
                            <td class="px-4 py-3">@include('partials.status-badge', ['status' => $carrier->status])</td>
                            <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                <a href="{{ route('carriers.edit', $carrier) }}" class="px-2.5 py-1 rounded border border-slate-300 text-xs font-medium">Edit</a>
                                <form action="{{ route('carriers.destroy', $carrier) }}" method="POST" class="inline" onsubmit="return confirm('Delete carrier {{ $carrier->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded bg-red-50 text-[#DC6262] border border-red-200 text-xs font-medium">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200">{{ $carriers->links() }}</div>
    </div>
</div>
@endsection
