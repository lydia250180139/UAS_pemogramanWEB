@extends('layouts.app')

@section('title', 'Notifications')
@section('page-title', 'Notifications & Alerts')
@section('page-subtitle', 'Shipment milestones, 12h delay alerts, and Customs Hold notifications')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
    <div class="flex items-center justify-between mb-4">
        <h2 class="font-bold text-base text-[#101B2D]">Inbox</h2>
        <form action="{{ route('notifications.read-all') }}" method="POST">
            @csrf
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#101B2D] text-white text-xs font-semibold hover:bg-slate-800">Mark All Read</button>
        </form>
    </div>

    <div class="space-y-3">
        @forelse($notifications as $notif)
            <div class="p-4 rounded-xl border {{ $notif->read_at ? 'bg-slate-50 border-slate-200' : 'bg-teal-50/50 border-[#13B8A6]/40' }} flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#101B2D] text-white">{{ $notif->type }}</span>
                        <span class="font-bold text-sm text-[#101B2D]">{{ $notif->title }}</span>
                        @if(! $notif->read_at)
                            <span class="w-2 h-2 rounded-full bg-[#13B8A6]"></span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-600">{{ $notif->message }}</p>
                    <div class="text-[11px] text-slate-400">{{ $notif->created_at->format('d M Y H:i') }} UTC</div>
                </div>
                <div class="flex items-center gap-2">
                    @if($notif->shipment)
                        <a href="{{ route('shipments.show', $notif->shipment) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-[#101B2D] hover:bg-white">View Shipment</a>
                    @endif
                    @if(! $notif->read_at)
                        <form action="{{ route('notifications.read', $notif) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#13B8A6] text-[#101B2D] text-xs font-bold">Mark Read</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500 text-center py-6">No notifications available.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $notifications->links() }}</div>
</div>
@endsection
