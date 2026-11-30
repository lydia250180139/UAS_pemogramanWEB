@php
    $badgeStyles = [
        'CREATED' => 'bg-slate-100 text-slate-700 border-slate-200',
        'BOOKED' => 'bg-sky-50 text-sky-700 border-sky-200',
        'PICKED_UP' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'IN_TRANSIT' => 'bg-teal-50 text-teal-700 border-teal-200',
        'DELIVERED' => 'bg-green-50 text-green-700 border-green-200',
        'OPEN' => 'bg-red-50 text-red-700 border-red-200',
        'INVESTIGATING' => 'bg-amber-50 text-amber-700 border-amber-200',
        'RESOLVED' => 'bg-green-50 text-green-700 border-green-200',
        'LOW' => 'bg-amber-50 text-amber-700 border-amber-200',
        'MEDIUM' => 'bg-orange-50 text-orange-700 border-orange-200',
        'HIGH' => 'bg-red-50 text-red-700 border-red-200',
        'ACTIVE' => 'bg-green-50 text-green-700 border-green-200',
        'INACTIVE' => 'bg-slate-100 text-slate-600 border-slate-200',
    ];
    $style = $badgeStyles[$status] ?? 'bg-slate-100 text-slate-700 border-slate-200';
@endphp
<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $style }}">
    {{ $text ?? strtoupper(str_replace('_', ' ', $status)) }}
</span>
