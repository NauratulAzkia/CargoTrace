@extends('layouts.app')

@section('title', 'Exceptions')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white tracking-tight">Exception triage</h1>
        <p class="text-xs text-slate-400 mt-1">Monitor and resolve disruptions across active consignments &middot; Focus: {{ config('cargotrace.primary_exception_focus') }}</p>
    </div>

    <form method="GET" action="{{ route('exceptions.index') }}" class="flex flex-wrap items-center gap-2">
        <select name="type" onchange="this.form.submit()" class="rounded-xl bg-[#1E0B12] border border-[#3A1622] px-3 py-2 text-xs text-slate-200">
            <option value="">All types</option>
            @foreach($types as $type)
                <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->value }}</option>
            @endforeach
        </select>

        <select name="status" onchange="this.form.submit()" class="rounded-xl bg-[#1E0B12] border border-[#3A1622] px-3 py-2 text-xs text-slate-200">
            <option value="">All statuses</option>
            @foreach($statuses as $st)
                <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->value }}</option>
            @endforeach
        </select>

        <select name="severity" onchange="this.form.submit()" class="rounded-xl bg-[#1E0B12] border border-[#3A1622] px-3 py-2 text-xs text-slate-200">
            <option value="">All severities</option>
            @foreach($severities as $sev)
                <option value="{{ $sev->value }}" @selected(request('severity') === $sev->value)>{{ $sev->value }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="space-y-4">
    @forelse($exceptions as $exc)
    <div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('shipments.show', $exc->shipment) }}" class="font-mono text-sm font-bold text-rose-400 hover:underline">
                    {{ $exc->shipment->shipment_number }}
                </a>
                <span class="font-mono text-xs text-slate-400">
                    {{ $exc->shipment->origin->code }} &rarr; {{ $exc->shipment->destination->code }}
                </span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30">{{ $exc->type->value }}</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-amber-500/15 text-amber-400">{{ $exc->severity->value }}</span>
            </div>
            <div class="flex items-center gap-3 font-mono text-xs">
                <span class="text-slate-500">Detected {{ $exc->detected_at->diffForHumans() }}</span>
                <span class="font-bold {{ $exc->status->value === 'RESOLVED' ? 'text-emerald-400' : 'text-rose-400' }}">{{ $exc->status->value }}</span>
            </div>
        </div>

        <p class="text-sm text-slate-300 mt-3">{{ $exc->description }}</p>

        @if($exc->resolution_notes)
            <div class="mt-3 p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-xs text-emerald-300">
                <span class="font-mono font-semibold">RESOLUTION:</span> {{ $exc->resolution_notes }}
            </div>
        @endif

        @can('resolve', $exc)
            @if($exc->status->value !== 'RESOLVED')
            <form method="POST" action="{{ route('exceptions.status', $exc) }}" class="mt-4 pt-4 border-t border-[#3A1622] flex flex-col sm:flex-row gap-2.5">
                @csrf
                @method('PATCH')
                <select name="status" class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
                    <option value="INVESTIGATING" @selected($exc->status->value === 'INVESTIGATING')>INVESTIGATING</option>
                    <option value="RESOLVED">RESOLVED</option>
                </select>
                <input type="text" name="resolution_notes" placeholder="Enter resolution notes (required when resolving)..." class="flex-1 rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white placeholder-slate-500">
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-bold transition">Update Ticket</button>
            </form>
            @endif
        @endcan
    </div>
    @empty
    <div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-10 text-center text-sm text-slate-500">
        No exception tickets found.
    </div>
    @endforelse
</div>

<div class="mt-4">
    {{ $exceptions->links() }}
</div>
@endsection
