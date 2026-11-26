@extends('layouts.app')

@section('title', 'Edit Location')
@section('page-title', 'Edit Location: ' . $location->name)

@section('content')
<div class="max-w-xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
    <form action="{{ route('locations.update', $location) }}" method="POST" class="space-y-4 text-sm">
        @csrf
        @method('PUT')
        <input type="text" name="name" value="{{ old('name', $location->name) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
        <div class="grid grid-cols-2 gap-3">
            <input type="text" name="city" value="{{ old('city', $location->city) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="country" value="{{ old('country', $location->country) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
        </div>
        <div class="grid grid-cols-3 gap-3">
            <input type="text" name="country_code" value="{{ old('country_code', $location->country_code) }}" maxlength="2" required class="w-full px-3 py-2 rounded-lg border border-slate-300 uppercase">
            <select name="region" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                @foreach(['SOUTHEAST_ASIA', 'EUROPE', 'TRANSIT_HUB'] as $reg)
                    <option value="{{ $reg }}" @selected($location->region === $reg)>{{ $reg }}</option>
                @endforeach
            </select>
            <select name="location_type" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                @foreach(['PORT', 'AIRPORT', 'WAREHOUSE', 'CUSTOMS_HUB', 'DISTRIBUTION_CENTER'] as $lt)
                    <option value="{{ $lt }}" @selected($location->location_type === $lt)>{{ $lt }}</option>
                @endforeach
            </select>
        </div>
        <textarea name="address" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300">{{ old('address', $location->address) }}</textarea>
        <div class="grid grid-cols-2 gap-3">
            <input type="number" step="0.0000001" name="latitude" value="{{ old('latitude', $location->latitude) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" step="0.0000001" name="longitude" value="{{ old('longitude', $location->longitude) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ route('locations.index') }}" class="px-4 py-2 rounded-lg border border-slate-300">Cancel</a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-[#101B2D] text-white font-semibold">Save Location</button>
        </div>
    </form>
</div>
@endsection
