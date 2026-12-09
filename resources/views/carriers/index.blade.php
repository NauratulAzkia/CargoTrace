@extends('layouts.app')

@section('title', 'Carriers')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white tracking-tight">Carriers network</h1>
        <p class="text-xs text-slate-400 mt-1">Global ocean and air freight partners.</p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5">
        <form method="GET" action="{{ route('carriers.index') }}">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search carrier..."
                class="rounded-xl bg-[#1E0B12] border border-[#3A1622] px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-rose-400">
        </form>
        @if(in_array(auth()->user()->role->value, ['admin', 'operator'], true))
        <button type="button" onclick="document.getElementById('add-carrier-panel').classList.toggle('hidden')"
            class="px-4 py-2 rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-bold transition">
            + Add carrier
        </button>
        @endif
    </div>
</div>

@if(in_array(auth()->user()->role->value, ['admin', 'operator'], true))
<form id="add-carrier-panel" method="POST" action="{{ route('carriers.store') }}" class="hidden mb-6 rounded-2xl bg-[#1E0B12] border border-rose-400/30 p-5 grid grid-cols-1 sm:grid-cols-5 gap-3">
    @csrf
    <input type="text" name="name" required placeholder="Carrier Name *" class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
    <input type="text" name="code" required placeholder="Code (e.g. ONE) *" class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white uppercase">
    <select name="type" required class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
        <option value="SEA">SEA</option>
        <option value="AIR">AIR</option>
        <option value="LAND">LAND</option>
        <option value="MULTIMODAL">MULTIMODAL</option>
    </select>
    <input type="email" name="contact_email" placeholder="Contact Email" class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
    <button type="submit" class="rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-bold px-4 py-2">Save Carrier</button>
</form>
@endif

<div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-[#3A1622] text-sm">
            <thead class="bg-[#16070C] font-mono text-[11px] uppercase tracking-wider text-slate-400">
                <tr>
                    <th class="px-6 py-3.5 text-left">Carrier</th>
                    <th class="px-6 py-3.5 text-left">Code</th>
                    <th class="px-6 py-3.5 text-left">Mode</th>
                    <th class="px-6 py-3.5 text-left">Shipments</th>
                    <th class="px-6 py-3.5 text-left">Status</th>
                    @if(in_array(auth()->user()->role->value, ['admin', 'operator'], true))
                    <th class="px-6 py-3.5 text-right">Action</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-[#3A1622]/70">
                @foreach($carriers as $carrier)
                <tr class="hover:bg-slate-800/30 transition">
                    <td class="px-6 py-4">
                        <div class="font-semibold text-white">{{ $carrier->name }}</div>
                        <div class="font-mono text-[11px] text-slate-500">{{ $carrier->contact_email ?? '—' }}</div>
                    </td>
                    <td class="px-6 py-4 font-mono text-xs font-bold text-rose-400">{{ $carrier->code }}</td>
                    <td class="px-6 py-4 font-mono text-xs text-slate-300">{{ $carrier->type }}</td>
                    <td class="px-6 py-4 font-mono text-xs text-slate-300">{{ $carrier->shipments_count }}</td>
                    <td class="px-6 py-4 font-mono text-xs font-bold {{ $carrier->is_active ? 'text-emerald-400' : 'text-rose-400' }}">
                        {{ $carrier->is_active ? 'ACTIVE' : 'INACTIVE' }}
                    </td>
                    @if(in_array(auth()->user()->role->value, ['admin', 'operator'], true))
                    <td class="px-6 py-4 text-right">
                        <form method="POST" action="{{ route('carriers.toggle', $carrier) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="px-3 py-1 rounded-lg border border-[#4A1D2C] bg-[#270F18] hover:border-rose-400 text-xs font-medium text-slate-200 transition">
                                {{ $carrier->is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                    </td>
                    @endif
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
