@extends('layouts.app')

@section('title', 'Locations & Hubs')
@section('page-title', 'Locations & International Ports')
@section('page-subtitle', 'Manage Southeast Asia & Europe hubs with External Geocoding API coordinate lookup')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <h2 class="font-bold text-base text-[#101B2D] mb-4">Add Location / Port</h2>
        <form action="{{ route('locations.store') }}" method="POST" class="space-y-3 text-sm">
            @csrf
            <input id="locName" type="text" name="name" value="{{ old('name') }}" required placeholder="Location Name *" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            <div class="grid grid-cols-2 gap-2">
                <input id="locCity" type="text" name="city" value="{{ old('city') }}" required placeholder="City *" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                <input id="locCountry" type="text" name="country" value="{{ old('country') }}" required placeholder="Country *" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input type="text" name="country_code" value="{{ old('country_code') }}" maxlength="2" required placeholder="ISO2 (e.g. NL) *" class="w-full px-3 py-2 rounded-lg border border-slate-300 uppercase">
                <select name="region" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                    <option value="SOUTHEAST_ASIA">SOUTHEAST_ASIA</option>
                    <option value="EUROPE">EUROPE</option>
                    <option value="TRANSIT_HUB">TRANSIT_HUB</option>
                </select>
            </div>
            <select name="location_type" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                <option value="PORT">PORT</option>
                <option value="AIRPORT">AIRPORT</option>
                <option value="CUSTOMS_HUB">CUSTOMS_HUB</option>
                <option value="WAREHOUSE">WAREHOUSE</option>
                <option value="DISTRIBUTION_CENTER">DISTRIBUTION_CENTER</option>
            </select>
            <textarea id="locAddress" name="address" rows="2" placeholder="Street / Port Address" class="w-full px-3 py-2 rounded-lg border border-slate-300">{{ old('address') }}</textarea>

            <!-- External Geocoding API Trigger -->
            <div class="p-3 rounded-xl bg-[#F4F7FA] border border-slate-200 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-[#101B2D]">Coordinates</span>
                    <button type="button" onclick="lookupCoordinates()" class="px-2.5 py-1 rounded bg-[#13B8A6] text-[#101B2D] font-bold text-xs hover:bg-teal-400">
                        Geocode via API
                    </button>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input id="locLat" type="number" step="0.0000001" name="latitude" value="{{ old('latitude') }}" required placeholder="Latitude *" class="w-full px-3 py-1.5 rounded border border-slate-300 bg-white text-xs">
                    <input id="locLng" type="number" step="0.0000001" name="longitude" value="{{ old('longitude') }}" required placeholder="Longitude *" class="w-full px-3 py-1.5 rounded border border-slate-300 bg-white text-xs">
                </div>
                <div id="geocodeStatus" class="text-[11px] text-slate-500">Uses Nominatim OpenStreetMap API with safe fallback.</div>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-lg bg-[#101B2D] text-white font-semibold hover:bg-slate-800">Save Location</button>
        </form>
    </div>

    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F4F7FA] text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Location</th>
                        <th class="px-4 py-3">Region / Type</th>
                        <th class="px-4 py-3">Coordinates</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($locations as $loc)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-bold text-[#101B2D]">{{ $loc->name }}</div>
                                <div class="text-xs text-slate-500">{{ $loc->city }}, {{ $loc->country }} ({{ $loc->country_code }})</div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-semibold">{{ str_replace('_', ' ', $loc->region) }}</div>
                                <div class="text-[#13B8A6]">{{ $loc->location_type }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $loc->latitude }}, {{ $loc->longitude }}</td>
                            <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                <a href="{{ route('locations.edit', $loc) }}" class="px-2.5 py-1 rounded border border-slate-300 text-xs font-medium">Edit</a>
                                <form action="{{ route('locations.destroy', $loc) }}" method="POST" class="inline" onsubmit="return confirm('Delete location {{ $loc->name }}?')">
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
        <div class="p-4 border-t border-slate-200">{{ $locations->links() }}</div>
    </div>
</div>

<script>
async function lookupCoordinates() {
    const query = [
        document.getElementById('locAddress').value,
        document.getElementById('locCity').value,
        document.getElementById('locCountry').value,
        document.getElementById('locName').value
    ].filter(Boolean).join(', ');

    const statusEl = document.getElementById('geocodeStatus');
    if (query.trim().length < 3) {
        statusEl.textContent = 'Enter city and country first.';
        return;
    }

    statusEl.textContent = 'Looking up coordinates via Geocoding API...';
    try {
        const res = await fetch('{{ route('locations.geocode') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ query })
        });
        const data = await res.json();
        if (res.ok && data.ok) {
            document.getElementById('locLat').value = data.latitude;
            document.getElementById('locLng').value = data.longitude;
            statusEl.textContent = 'Resolved: ' + data.display_name;
        } else {
            statusEl.textContent = data.error || 'Could not resolve coordinates; please enter manually.';
        }
    } catch (e) {
        statusEl.textContent = 'Geocoding API unreachable; enter coordinates manually.';
    }
}
</script>
@endsection
