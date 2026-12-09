@extends('layouts.app')

@section('title', 'Shipments')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white tracking-tight">Shipments</h1>
        <p class="text-xs text-slate-400 mt-1">All consignments on the {{ strtolower(config('cargotrace.main_route')) }} corridor.</p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5">
        @can('create', App\Models\Shipment::class)
        <a href="{{ route('shipments.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-bold transition shadow-[0_0_15px_rgba(244,63,94,0.25)]">
            + New shipment
        </a>
        @endcan

        <form method="GET" action="{{ route('shipments.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search CT-2026-..."
                class="rounded-xl bg-[#1E0B12] border border-[#3A1622] px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-rose-400">

            <select name="status" onchange="this.form.submit()" class="rounded-xl bg-[#1E0B12] border border-[#3A1622] px-3 py-2 text-xs text-slate-200 focus:outline-none">
                <option value="">All statuses</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->value }}</option>
                @endforeach
            </select>
        </form>
    </div>
</div>

<div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-[#3A1622] text-sm">
            <thead class="bg-[#16070C] text-slate-400 font-mono text-[11px] uppercase tracking-wider">
                <tr>
                    <th class="px-5 py-3.5 text-left">Tracking ID</th>
                    <th class="px-5 py-3.5 text-left">Route</th>
                    <th class="px-5 py-3.5 text-left">Carrier</th>
                    <th class="px-5 py-3.5 text-left">Status</th>
                    <th class="px-5 py-3.5 text-left">Delay</th>
                    <th class="px-5 py-3.5 text-left">Exceptions</th>
                    <th class="px-5 py-3.5 text-right">Last Event</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#3A1622]/70">
                @forelse($shipments as $shipment)
                @php
                    $statusStyle = match($shipment->current_status->value) {
                        'DELIVERED' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30',
                        'IN_TRANSIT' => 'bg-sky-500/15 text-sky-400 border-sky-500/30',
                        'PICKED_UP' => 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30',
                        'BOOKED' => 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30',
                        default => 'bg-slate-700/40 text-slate-300 border-slate-600/50',
                    };
                    $openExcCount = $shipment->exceptions->count();
                    $lastEvent = $shipment->trackingEvents->first();
                @endphp
                <tr class="hover:bg-slate-800/30 transition cursor-pointer" onclick="window.location='{{ route('shipments.show', $shipment) }}'">
                    <td class="px-5 py-4">
                        <a href="{{ route('shipments.show', $shipment) }}" class="font-mono font-bold text-rose-400 hover:underline">{{ $shipment->shipment_number }}</a>
                        <div class="font-mono text-[11px] text-slate-500 mt-0.5">{{ $shipment->cargo_type }} &middot; {{ number_format($shipment->weight / 1000, 1) }} t</div>
                    </td>
                    <td class="px-5 py-4">
                        <div class="font-mono text-xs font-semibold text-white">{{ $shipment->origin->code }} &rarr; {{ $shipment->destination->code }}</div>
                        <div class="text-xs text-slate-500 mt-0.5 truncate max-w-[230px]">{{ $shipment->origin->name }} &rarr; {{ $shipment->destination->name }}</div>
                    </td>
                    <td class="px-5 py-4">
                        <div class="text-xs font-medium text-slate-200">{{ $shipment->carrier->name }}</div>
                        <div class="font-mono text-[11px] text-slate-500 mt-0.5">{{ $shipment->carrier->type }}</div>
                    </td>
                    <td class="px-5 py-4">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-mono font-semibold border {{ $statusStyle }}">
                            {{ str_replace('_', ' ', $shipment->current_status->value) }}
                        </span>
                    </td>
                    <td class="px-5 py-4">
                        @if($shipment->is_delayed)
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-mono font-semibold bg-rose-500/15 text-rose-400 border border-rose-500/30">
                                +{{ round($shipment->delay_minutes / 60, 0) }}h delayed
                            </span>
                        @else
                            <span class="font-mono text-[11px] text-slate-400">ON SCHEDULE</span>
                        @endif
                    </td>
                    <td class="px-5 py-4">
                        @if($openExcCount > 0)
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-mono font-semibold bg-amber-500/15 text-amber-400 border border-amber-500/30">
                                &#9888; {{ $openExcCount }} open
                            </span>
                        @else
                            <span class="text-slate-600">&mdash;</span>
                        @endif
                    </td>
                    <td class="px-5 py-4 text-right font-mono text-xs">
                        @if($lastEvent)
                            <div class="text-slate-200">{{ $lastEvent->event_time->format('M j') }}</div>
                            <div class="text-[11px] text-slate-500">{{ $lastEvent->event_time->diffForHumans() }}</div>
                        @else
                            <span class="text-slate-600">&mdash;</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-5 py-10 text-center text-slate-500">No shipments match the selected criteria.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4 flex items-center justify-between text-xs font-mono text-slate-400">
    <span>{{ $shipments->total() }} shipments &middot; page {{ $shipments->currentPage() }} of {{ $shipments->lastPage() }}</span>
    <div>{{ $shipments->links() }}</div>
</div>
@endsection
