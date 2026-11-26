@extends('layouts.app')

@section('title', 'Edit Carrier')
@section('page-title', 'Edit Carrier: ' . $carrier->name)

@section('content')
<div class="max-w-xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
    <form action="{{ route('carriers.update', $carrier) }}" method="POST" class="space-y-4 text-sm">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Carrier Name</label>
            <input type="text" name="name" value="{{ old('name', $carrier->name) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Carrier Code</label>
            <input type="text" name="code" value="{{ old('code', $carrier->code) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Contact Person</label>
                <input type="text" name="contact_person" value="{{ old('contact_person', $carrier->contact_person) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                    <option value="ACTIVE" @selected($carrier->status === 'ACTIVE')>ACTIVE</option>
                    <option value="INACTIVE" @selected($carrier->status === 'INACTIVE')>INACTIVE</option>
                </select>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <input type="email" name="email" value="{{ old('email', $carrier->email) }}" placeholder="Email" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="phone" value="{{ old('phone', $carrier->phone) }}" placeholder="Phone" class="w-full px-3 py-2 rounded-lg border border-slate-300">
        </div>
        <textarea name="address" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300">{{ old('address', $carrier->address) }}</textarea>
        <div class="flex justify-end gap-2">
            <a href="{{ route('carriers.index') }}" class="px-4 py-2 rounded-lg border border-slate-300">Cancel</a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-[#101B2D] text-white font-semibold">Save Carrier</button>
        </div>
    </form>
</div>
@endsection
