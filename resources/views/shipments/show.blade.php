@extends('layouts.app')

@section('title', $shipment->shipment_number)

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    .leaflet-container { background: #12060A; }
    .leaflet-tile-pane {
        filter: invert(100%) hue-rotate(180deg) brightness(92%) contrast(92%) saturate(70%);
    }
    .leaflet-control-zoom a {
        background-color: #1E0B12 !important;
        color: #e2e8f0 !important;
        border-color: #1e293b !important;
    }
    .leaflet-control-zoom a:hover {
        background-color: #1e293b !important;
        color: #fb7185 !important;
    }
</style>
@endpush

@section('content')
<div class="mb-4">
    <a href="{{ route('shipments.index') }}" class="text-xs font-medium text-slate-400 hover:text-white transition">&larr; All shipments</a>
</div>

<!-- Top Hero Card -->
<div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-6 mb-6">
    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
        <div>
            <div class="font-mono text-[11px] uppercase tracking-wider text-slate-400">
                {{ $shipment->carrier->name }} &middot; {{ $shipment->carrier->type }} &middot; {{ $shipment->cargo_type }}
            </div>
            <h1 class="text-3xl font-bold font-mono text-rose-400 mt-1">{{ $shipment->shipment_number }}</h1>
            <p class="text-sm text-slate-400 mt-1">
                {{ $shipment->origin->name }} ({{ $shipment->origin->code }}) &rarr; {{ $shipment->destination->name }} ({{ $shipment->destination->code }})
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @can('delete', $shipment)
            <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm('Delete this shipment?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-500/10 border border-rose-500/30 hover:bg-rose-500/20 text-rose-400 text-xs font-semibold transition">Delete</button>
            </form>
            @endcan

            @can('update', $shipment)
                @if(! $shipment->current_status->isTerminal())
                <a href="{{ route('shipments.edit', $shipment) }}" class="px-3.5 py-2 rounded-xl bg-[#270F18] border border-[#4A1D2C] hover:border-slate-500 text-slate-200 text-xs font-semibold transition">Edit</a>
                <button type="button" onclick="document.getElementById('operator-actions').scrollIntoView({behavior:'smooth'})" class="px-3.5 py-2 rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-bold transition">+ Add tracking event</button>
                @endif
            @endcan
        </div>
    </div>

    <!-- 5-Stage Progress Bar -->
    @php
        $steps = \App\Enums\ShipmentStatus::cases();
        $currentIndex = array_search($shipment->current_status, $steps, true);
    @endphp
    <div class="grid grid-cols-5 gap-2.5 mt-6">
        @foreach($steps as $idx => $step)
            @php
                $isCompleted = $idx < $currentIndex;
                $isCurrent = $idx === $currentIndex;
            @endphp
            <div>
                <div class="h-1.5 rounded-full {{ $isCompleted ? 'bg-emerald-400' : ($isCurrent ? 'bg-rose-500 shadow-[0_0_10px_rgba(244,63,94,0.6)]' : 'bg-slate-800') }}"></div>
                <div class="font-mono text-[10px] font-semibold mt-2 {{ $isCurrent ? 'text-rose-400' : ($isCompleted ? 'text-slate-300' : 'text-slate-500') }}">
                    @if($isCompleted) &#10003; @endif {{ str_replace('_', ' ', $step->value) }}
                </div>
            </div>
        @endforeach
    </div>

    <!-- 4 Telemetry Sub-Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mt-6">
        <div class="rounded-xl bg-[#270F18] border border-[#3A1622] p-3.5">
            <div class="font-mono text-[10px] uppercase tracking-wider text-slate-400">Expected Arrival</div>
            <div class="font-mono text-sm font-semibold text-white mt-1">{{ $shipment->expected_arrival->format('d M Y · H:i') }}</div>
        </div>
        <div class="rounded-xl bg-[#270F18] border border-[#3A1622] p-3.5">
            <div class="font-mono text-[10px] uppercase tracking-wider text-slate-400">Estimated Arrival</div>
            <div class="font-mono text-sm font-semibold text-white mt-1">{{ optional($shipment->estimated_arrival)->format('d M Y · H:i') ?? '—' }}</div>
        </div>
        <div class="rounded-xl bg-[#270F18] border border-[#3A1622] p-3.5">
            <div class="font-mono text-[10px] uppercase tracking-wider text-slate-400">Delay &middot; Tolerance {{ config('cargotrace.delay_threshold_hours') }}H</div>
            <div class="font-mono text-sm font-semibold mt-1 {{ $shipment->is_delayed ? 'text-rose-400' : 'text-emerald-400' }}">
                {{ $shipment->is_delayed ? '+' . round($shipment->delay_minutes / 60, 1) . 'h delayed' : 'On schedule' }}
            </div>
        </div>
        <div class="rounded-xl bg-[#270F18] border border-[#3A1622] p-3.5">
            <div class="font-mono text-[10px] uppercase tracking-wider text-slate-400">Customer</div>
            <div class="text-sm font-semibold text-white mt-1 truncate">{{ $shipment->customer->company_name ?? $shipment->customer->name }}</div>
        </div>
    </div>
</div>

<!-- Row 2: Route Map + Tracking Timeline -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6">
    <div class="lg:col-span-7 rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h2 class="text-sm font-bold text-white">Route</h2>
            <div class="flex items-center gap-3 font-mono text-[10px] text-slate-400">
                <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-rose-500"></span> ORIGIN</span>
                <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-blue-500"></span> WAYPOINT</span>
                <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-400"></span> CURRENT</span>
                <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-400"></span> DESTINATION</span>
            </div>
        </div>
        <div id="shipment-map" class="w-full h-80 rounded-xl border border-[#3A1622] z-0"></div>
    </div>

    <div class="lg:col-span-5 rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5 flex flex-col">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-bold text-white">Tracking timeline</h2>
            <span class="font-mono text-[10px] text-slate-400">{{ $shipment->trackingEvents->count() }} EVENTS &middot; APPEND-ONLY</span>
        </div>

        <div class="overflow-y-auto max-h-72 pl-3 pr-2">
            <ol class="relative border-l border-[#4A1D2C] space-y-5">
                @foreach($shipment->trackingEvents->sortByDesc('event_time') as $event)
                <li class="ml-5 relative">
                    <span class="absolute -left-[27px] top-1 flex items-center justify-center w-3 h-3 rounded-full {{ $loop->first ? 'bg-rose-500 shadow-[0_0_10px_#fb7185] ring-4 ring-rose-500/20' : 'bg-slate-600 ring-4 ring-[#1E0B12]' }}"></span>
                    <div class="flex flex-wrap items-center gap-2 font-mono text-[11px]">
                        <span class="px-2 py-0.5 rounded bg-slate-800/90 font-bold {{ $loop->first ? 'text-rose-400' : 'text-slate-200' }}">{{ $event->status->value }}</span>
                        <span class="text-slate-400">{{ $event->event_time->format('d M Y · H:i') }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-xs font-medium text-rose-400 mt-1.5">
                        <svg class="w-3.5 h-3.5 shrink-0 text-teal-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>{{ $event->location_name }}</span>
                    </div>
                    <p class="text-xs text-slate-300/90 mt-1 leading-relaxed">{{ $event->description }}</p>
                </li>
                @endforeach
            </ol>
        </div>
    </div>
</div>

<!-- Row 3: Live Weather (Origin & Destination) + Exception Tickets -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6">
    <div class="lg:col-span-6 rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-bold text-white flex items-center gap-2">
                <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/></svg>
                Live weather
            </h2>
            <div class="flex items-center gap-2">
                <span class="font-mono text-[10px] text-slate-400">OPEN-METEO</span>
                <button type="button" onclick="refreshAllWeather()" class="px-2 py-0.5 rounded bg-[#270F18] border border-[#4A1D2C] hover:border-rose-400 text-[10px] font-mono text-slate-300 transition">Refresh</button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <!-- Origin Weather -->
            <div id="weather-origin" class="rounded-xl bg-[#270F18] border border-[#3A1622] p-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-[10px] text-slate-400 truncate">ORIGIN &middot; {{ $shipment->origin->code }} ({{ $shipment->origin->city }})</span>
                    <span class="weather-badge shrink-0 px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-800 text-slate-400">LOADING</span>
                </div>
                <div class="mt-2.5 flex items-baseline gap-2">
                    <span class="weather-temp text-2xl font-bold text-white">--&deg;C</span>
                    <span class="weather-cond text-xs text-slate-300">Fetching...</span>
                </div>
                <div class="mt-2 flex items-center gap-1.5 font-mono text-[11px] text-slate-400">
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.59 4.59A2 2 0 1111 8H2m10.59 11.41A2 2 0 1014 16H2m15.73-8.27A2.5 2.5 0 1119.5 12H2"/></svg>
                    <span class="weather-wind">-- km/h</span>
                </div>
            </div>

            <!-- Destination Weather -->
            <div id="weather-dest" class="rounded-xl bg-[#270F18] border border-[#3A1622] p-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-[10px] text-slate-400 truncate">DESTINATION &middot; {{ $shipment->destination->code }} ({{ $shipment->destination->city }})</span>
                    <span class="weather-badge shrink-0 px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-800 text-slate-400">LOADING</span>
                </div>
                <div class="mt-2.5 flex items-baseline gap-2">
                    <span class="weather-temp text-2xl font-bold text-white">--&deg;C</span>
                    <span class="weather-cond text-xs text-slate-300">Fetching...</span>
                </div>
                <div class="mt-2 flex items-center gap-1.5 font-mono text-[11px] text-slate-400">
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.59 4.59A2 2 0 1111 8H2m10.59 11.41A2 2 0 1014 16H2m15.73-8.27A2.5 2.5 0 1119.5 12H2"/></svg>
                    <span class="weather-wind">-- km/h</span>
                </div>
            </div>
        </div>
    </div>

    <div class="lg:col-span-6 rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-bold text-white">Exception tickets</h2>
            @can('manageException', $shipment)
                @if(! $shipment->current_status->isTerminal())
                <button type="button" onclick="document.getElementById('exception-form').classList.toggle('hidden')" class="px-3 py-1 rounded-lg bg-[#270F18] border border-[#4A1D2C] hover:border-rose-400 text-xs font-semibold text-slate-200 transition">
                    + Open ticket
                </button>
                @endif
            @endcan
        </div>

        <div class="space-y-3">
            @forelse($shipment->exceptions as $exc)
            <div class="rounded-xl bg-[#270F18] border border-[#3A1622] p-3.5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30">{{ $exc->type->value }}</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-amber-500/15 text-amber-400">{{ $exc->severity->value }}</span>
                    </div>
                    <span class="font-mono text-[11px] font-bold {{ $exc->status->value === 'RESOLVED' ? 'text-emerald-400' : 'text-rose-400' }}">
                        {{ $exc->status->value }}
                    </span>
                </div>
                <p class="text-xs text-slate-300 mt-2">{{ $exc->description }}</p>
                @if($exc->resolution_notes)
                    <p class="text-[11px] text-emerald-300 bg-emerald-500/10 border border-emerald-500/20 rounded-lg p-2 mt-2">Resolution: {{ $exc->resolution_notes }}</p>
                @endif
                @can('resolve', $exc)
                    @if($exc->status->value !== 'RESOLVED')
                    <form method="POST" action="{{ route('exceptions.status', $exc) }}" class="mt-2.5 pt-2.5 border-t border-[#3A1622] flex flex-col sm:flex-row gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="rounded-lg bg-[#16070C] border border-[#4A1D2C] px-2 py-1 text-xs text-white">
                            <option value="INVESTIGATING" @selected($exc->status->value === 'INVESTIGATING')>INVESTIGATING</option>
                            <option value="RESOLVED">RESOLVED</option>
                        </select>
                        <input type="text" name="resolution_notes" placeholder="Resolution notes (required if RESOLVED)" class="flex-1 rounded-lg bg-[#16070C] border border-[#4A1D2C] px-2.5 py-1 text-xs text-white">
                        <button type="submit" class="px-3 py-1 rounded-lg bg-rose-500 text-white text-xs font-bold">Save</button>
                    </form>
                    @endif
                @endcan
            </div>
            @empty
            <p class="text-xs text-slate-500">No disruptions reported for this shipment.</p>
            @endforelse
        </div>
    </div>
</div>

<!-- Cargo Manifest -->
@php
    $totalDeclared = $shipment->items->sum('declared_value');
@endphp
<div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-6 mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
        <h2 class="text-sm font-bold text-white flex items-center gap-2">
            <span class="text-rose-400">&#9635;</span> Cargo manifest
        </h2>
        <span class="font-mono text-xs text-slate-400">
            {{ number_format($shipment->weight) }} kg &middot; {{ number_format($shipment->volume) }} m&sup3; &middot; ${{ number_format($totalDeclared) }}
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-[#3A1622] text-xs">
            <thead class="font-mono text-[10px] uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="py-2.5 text-left">SKU</th>
                    <th class="py-2.5 text-left">Item</th>
                    <th class="py-2.5 text-left">HS Code</th>
                    <th class="py-2.5 text-right">Qty</th>
                    <th class="py-2.5 text-right">Weight</th>
                    <th class="py-2.5 text-right">Value</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#3A1622]/70">
                @foreach($shipment->items as $item)
                <tr>
                    <td class="py-3 font-mono text-slate-400">{{ $item->sku ?? '—' }}</td>
                    <td class="py-3 font-medium text-white">{{ $item->name }}</td>
                    <td class="py-3 font-mono text-slate-300">{{ $item->hs_code ?? '—' }}</td>
                    <td class="py-3 font-mono text-right text-slate-300">{{ $item->quantity }}</td>
                    <td class="py-3 font-mono text-right text-slate-300">{{ number_format($item->weight) }} kg</td>
                    <td class="py-3 font-mono text-right text-slate-200">${{ number_format($item->declared_value ?? 0) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Operator Controls -->
@can('updateStatus', $shipment)
@if(! $shipment->current_status->isTerminal())
<div id="operator-actions" class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <form method="POST" action="{{ route('shipments.status', $shipment) }}" class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5 space-y-3">
        @csrf
        <h3 class="font-bold text-white text-sm">Advance Lifecycle Status</h3>
        <select name="status" required class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
            @foreach($allowedNextStatuses as $next)
                <option value="{{ $next->value }}">{{ $next->value }}</option>
            @endforeach
        </select>
        <select name="location_id" class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
            <option value="">-- Optional Hub --</option>
            @foreach($locations as $loc)
                <option value="{{ $loc->id }}">[{{ $loc->code }}] {{ $loc->name }}</option>
            @endforeach
        </select>
        <input type="text" name="description" required placeholder="Status update description *" class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
        <input type="datetime-local" name="estimated_arrival" class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
        <button type="submit" class="w-full py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-[#12060A] text-xs font-bold transition">Update Status</button>
    </form>

    <form method="POST" action="{{ route('shipments.tracking', $shipment) }}" class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5 space-y-3">
        @csrf
        <h3 class="font-bold text-white text-sm">Add Tracking Checkpoint</h3>
        <select name="location_id" class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
            <option value="">-- Custom Location --</option>
            @foreach($locations as $loc)
                <option value="{{ $loc->id }}">[{{ $loc->code }}] {{ $loc->name }}</option>
            @endforeach
        </select>
        <input type="text" name="location_name" placeholder="Custom Location Name" class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
        <input type="text" name="description" required placeholder="Checkpoint description *" class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
        <input type="datetime-local" name="event_time" class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
        <button type="submit" class="w-full py-2 rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-bold transition">Append Event</button>
    </form>

    <form id="exception-form" method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5 space-y-3">
        @csrf
        <h3 class="font-bold text-white text-sm">Report Exception Ticket</h3>
        <div class="grid grid-cols-2 gap-2">
            <select name="type" required class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-2 py-2 text-xs text-white">
                @foreach($exceptionTypes as $type)
                    <option value="{{ $type->value }}">{{ $type->value }}</option>
                @endforeach
            </select>
            <select name="severity" required class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-2 py-2 text-xs text-white">
                @foreach($exceptionSeverities as $sev)
                    <option value="{{ $sev->value }}">{{ $sev->value }}</option>
                @endforeach
            </select>
        </div>
        <textarea name="description" rows="2" required placeholder="Describe disruption..." class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white"></textarea>
        <input type="datetime-local" name="estimated_arrival" class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
        <button type="submit" class="w-full py-2 rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-bold transition">Open Ticket</button>
    </form>
</div>
@endif
@endcan
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const originPoint = [{{ $shipment->origin->latitude }}, {{ $shipment->origin->longitude }}];
const destPoint = [{{ $shipment->destination->latitude }}, {{ $shipment->destination->longitude }}];
const checkpoints = @json($mapPoints);

const map = L.map('shipment-map').setView(originPoint, 3);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 19
}).addTo(map);

const bounds = [originPoint, destPoint];

L.circleMarker(originPoint, { radius: 7, color: '#fb7185', fillColor: '#fb7185', fillOpacity: 0.9 })
    .addTo(map).bindPopup('<b>Origin:</b> {{ $shipment->origin->name }}');

L.circleMarker(destPoint, { radius: 7, color: '#22c55e', fillColor: '#22c55e', fillOpacity: 0.9 })
    .addTo(map).bindPopup('<b>Destination:</b> {{ $shipment->destination->name }}');

const routeCoords = [originPoint];
checkpoints.forEach((pt, index) => {
    const coord = [pt.lat, pt.lng];
    routeCoords.push(coord);
    bounds.push(coord);
    const isLast = index === checkpoints.length - 1;
    L.circleMarker(coord, {
        radius: isLast ? 7 : 5,
        color: isLast ? '#f59e0b' : '#3b82f6',
        fillColor: isLast ? '#f59e0b' : '#3b82f6',
        fillOpacity: 0.95
    }).addTo(map).bindPopup(`<b>${pt.status}</b><br>${pt.location_name}<br><small>${pt.event_time}</small>`);
});

if (routeCoords.length === 1 || (routeCoords[routeCoords.length - 1][0] !== destPoint[0])) {
    routeCoords.push(destPoint);
}

L.polyline(routeCoords, { color: '#94a3b8', weight: 2, dashArray: '6, 6', opacity: 0.75 }).addTo(map);
map.fitBounds(bounds, { padding: [35, 35] });

async function loadWeatherCard(containerId, lat, lon) {
    const card = document.getElementById(containerId);
    const badge = card.querySelector('.weather-badge');
    const temp = card.querySelector('.weather-temp');
    const cond = card.querySelector('.weather-cond');
    const wind = card.querySelector('.weather-wind');

    try {
        const res = await fetch(`/api/weather?lat=${lat}&lon=${lon}`, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        if (!res.ok || !data.ok) throw new Error(data.message || 'Unavailable');

        temp.innerHTML = `${Math.round(data.temperature_c)}&deg;C`;
        cond.textContent = data.condition;
        wind.textContent = `${data.wind_speed_kmh} km/h · gusts ${data.wind_gusts_kmh} km/h`;

        if (data.risk_level === 'HIGH') {
            badge.textContent = 'HIGH RISK';
            badge.className = 'weather-badge px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-500/20 text-rose-400 border border-rose-500/30';
        } else {
            badge.textContent = 'LOW RISK';
            badge.className = 'weather-badge px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30';
        }
    } catch (e) {
        badge.classList.add('hidden');
        cond.textContent = 'Weather data unavailable';
    }
}

function refreshAllWeather() {
    loadWeatherCard('weather-origin', {{ $shipment->origin->latitude }}, {{ $shipment->origin->longitude }});
    loadWeatherCard('weather-dest', {{ $shipment->destination->latitude }}, {{ $shipment->destination->longitude }});
}

document.addEventListener('DOMContentLoaded', refreshAllWeather);
</script>
@endpush
