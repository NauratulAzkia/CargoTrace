@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-white tracking-tight">Notification center</h1>
    <p class="text-xs text-slate-400 mt-1">Delay alerts, lifecycle transitions, and exception updates.</p>
</div>

<div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] divide-y divide-[#3A1622] overflow-hidden">
    @forelse($notifications as $notification)
    <div class="p-5 flex items-start justify-between gap-4 {{ $notification->is_read ? '' : 'bg-rose-500/5' }}">
        <div>
            <div class="flex items-center gap-2.5">
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-slate-800 text-rose-400">{{ $notification->type }}</span>
                <h3 class="text-sm font-semibold text-white">{{ $notification->title }}</h3>
            </div>
            <p class="text-xs text-slate-300 mt-1.5">{{ $notification->message }}</p>
            <div class="font-mono text-[11px] text-slate-500 mt-2">
                {{ $notification->created_at->diffForHumans() }}
                @if($notification->shipment)
                    &middot; <a href="{{ route('shipments.show', $notification->shipment) }}" class="text-rose-400 hover:underline">Inspect Shipment &rarr;</a>
                @endif
            </div>
        </div>
        @if(! $notification->is_read)
        <form method="POST" action="{{ route('notifications.read', $notification) }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="px-3 py-1.5 rounded-lg border border-[#4A1D2C] bg-[#270F18] text-xs font-semibold text-slate-200 hover:border-rose-400 transition">
                Mark Read
            </button>
        </form>
        @endif
    </div>
    @empty
    <div class="p-10 text-center text-sm text-slate-500">No notifications yet.</div>
    @endforelse
</div>

<div class="mt-4">
    {{ $notifications->links() }}
</div>
@endsection
