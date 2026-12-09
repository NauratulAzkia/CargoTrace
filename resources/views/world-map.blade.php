@extends('layouts.app')

@section('title', 'World Map')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    .leaflet-container { background: #12060A; }
    .leaflet-tile-pane { filter: invert(100%) hue-rotate(180deg) brightness(92%) contrast(92%) saturate(70%); }
    .leaflet-control-zoom a { background-color: #1E0B12 !important; color: #e2e8f0 !important; border-color: #1e293b !important; }
</style>
@endpush

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white tracking-tight">Global World Map</h1>
        <p class="text-xs text-slate-400 mt-1">Interactive live corridor tracking across {{ config('cargotrace.main_route') }}.</p>
    </div>
    <div class="flex items-center gap-3 font-mono text-[11px] text-slate-400">
        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> ON SCHEDULE</span>
        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> DELAYED</span>
        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span> DELIVERED</span>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <div class="lg:col-span-8 rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-4">
        <div id="world-map" class="w-full h-[520px] rounded-xl border border-[#3A1622] z-0"></div>
    </div>

    <div class="lg:col-span-4 rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5 flex flex-col">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-bold text-white">Active Corridor Feed</h2>
            <span class="font-mono text-[10px] text-slate-400">{{ $shipments->count() }} SHIPMENTS</span>
        </div>
        <div class="space-y-2.5 overflow-y-auto max-h-[460px] pr-1">
            @foreach($mapShipments as $ms)
            <div onclick="focusShipment({{ $ms['current']['lat'] }}, {{ $ms['current']['lng'] }}, {{ $ms['id'] }})"
                class="cursor-pointer rounded-xl bg-[#270F18] border border-[#3A1622] hover:border-rose-400/50 p-3.5 transition">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-xs font-bold text-rose-400">{{ $ms['shipment_number'] }}</span>
                    @if($ms['is_delayed'])
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-500/15 text-rose-400">+{{ $ms['delay_hours'] }}h</span>
                    @else
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-500/15 text-emerald-400">{{ $ms['status'] }}</span>
                    @endif
                </div>
                <div class="font-mono text-[11px] text-slate-300 mt-1.5">{{ $ms['origin']['code'] }} &rarr; {{ $ms['destination']['code'] }} ({{ $ms['carrier'] }})</div>
                <div class="flex items-center justify-between mt-2">
                    <span class="text-[11px] text-slate-400 truncate">{{ $ms['current']['location_name'] }}</span>
                    <a href="{{ $ms['url'] }}" onclick="event.stopPropagation()" class="font-mono text-[10px] text-rose-400 hover:underline shrink-0 ml-2">Inspect &rarr;</a>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const shipments = @json($mapShipments);
const map = L.map('world-map').setView([25, 55], 2);

L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 18
}).addTo(map);

const markersById = {};
const bounds = [];

shipments.forEach(s => {
    const color = s.status === 'DELIVERED' ? '#22c55e' : (s.is_delayed ? '#f43f5e' : '#fb7185');
    const orig = [s.origin.lat, s.origin.lng];
    const curr = [s.current.lat, s.current.lng];
    const dest = [s.destination.lat, s.destination.lng];

    bounds.push(orig, dest);

    L.polyline([orig, curr, dest], { color, weight: 1.8, dashArray: '5, 5', opacity: 0.55 }).addTo(map);

    const marker = L.circleMarker(curr, {
        radius: 7,
        color: color,
        fillColor: color,
        fillOpacity: 0.9
    }).addTo(map).bindPopup(
        `<div style="font-family:monospace;font-size:12px;">
            <b>${s.shipment_number}</b> (${s.status})<br>
            ${s.origin.code} &rarr; ${s.destination.code}<br>
            <small>${s.current.location_name}</small><br>
            <a href="${s.url}" style="color:#0284c7;font-weight:bold;">Open Details &rarr;</a>
        </div>`
    );

    markersById[s.id] = marker;
});

if (bounds.length > 0) {
    map.fitBounds(bounds, { padding: [30, 30] });
}

function focusShipment(lat, lng, id) {
    map.flyTo([lat, lng], 5, { duration: 0.8 });
    if (markersById[id]) {
        markersById[id].openPopup();
    }
}
</script>
@endpush
