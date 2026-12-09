@extends('layouts.app')

@section('title', 'Locations')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white tracking-tight">Locations &amp; hubs</h1>
        <p class="text-xs text-slate-400 mt-1">Ports, airports, and transit hubs with geospatial coordinates.</p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5">
        <form method="GET" action="{{ route('locations.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search port or code..."
                class="rounded-xl bg-[#1E0B12] border border-[#3A1622] px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-rose-400">
            <select name="region" onchange="this.form.submit()" class="rounded-xl bg-[#1E0B12] border border-[#3A1622] px-3 py-2 text-xs text-slate-200">
                <option value="">All regions</option>
                @foreach($regions as $reg)
                    <option value="{{ $reg }}" @selected(request('region') === $reg)>{{ $reg }}</option>
                @endforeach
            </select>
        </form>
        @if(in_array(auth()->user()->role->value, ['admin', 'operator'], true))
        <button type="button" onclick="document.getElementById('add-location-panel').classList.toggle('hidden')"
            class="px-4 py-2 rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-bold transition">
            + Add location
        </button>
        @endif
    </div>
</div>

@if(in_array(auth()->user()->role->value, ['admin', 'operator'], true))
<form id="add-location-panel" method="POST" action="{{ route('locations.store') }}" class="hidden mb-6 rounded-2xl bg-[#1E0B12] border border-rose-400/30 p-5 grid grid-cols-1 sm:grid-cols-4 gap-3">
    @csrf
    <input type="text" name="name" required placeholder="Hub / Port Name *" class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
    <input type="text" name="code" required placeholder="UN/LOCODE (e.g. IDSUB) *" class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white uppercase">
    <select name="type" required class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
        <option value="PORT">PORT</option>
        <option value="AIRPORT">AIRPORT</option>
        <option value="HUB">HUB</option>
        <option value="WAREHOUSE">WAREHOUSE</option>
    </select>
    <input type="text" name="region" required placeholder="Region (e.g. Southeast Asia) *" class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
    <input type="text" name="city" required placeholder="City *" class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
    <input type="text" name="country" required placeholder="Country *" class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
    <input type="number" step="0.000001" name="latitude" required placeholder="Latitude *" class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
    <div class="flex gap-2">
        <input type="number" step="0.000001" name="longitude" required placeholder="Longitude *" class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
        <button type="submit" class="rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-bold px-4 py-2 shrink-0">Save</button>
    </div>
</form>
@endif

<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
    @foreach($locations as $loc)
    <div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5 hover:border-[#4A1D2C] transition">
        <div class="flex items-start justify-between gap-2">
            <div>
                <span class="font-mono text-xs font-bold text-rose-400">{{ $loc->code }}</span>
                <h3 class="text-sm font-bold text-white mt-0.5">{{ $loc->name }}</h3>
                <p class="text-xs text-slate-400">{{ $loc->city }}, {{ $loc->country }}</p>
            </div>
            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-slate-800 text-slate-300">{{ $loc->type }}</span>
        </div>

        <div class="mt-4 pt-3 border-t border-[#3A1622] flex items-center justify-between font-mono text-[11px] text-slate-400">
            <span>{{ $loc->region }}</span>
            <span>{{ number_format($loc->latitude, 4) }}, {{ number_format($loc->longitude, 4) }}</span>
        </div>
    </div>
    @endforeach
</div>
@endsection
