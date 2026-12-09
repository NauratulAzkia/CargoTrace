@extends('layouts.app')

@section('title', 'Edit ' . $shipment->shipment_number)

@section('content')
<div class="mb-6">
    <a href="{{ route('shipments.show', $shipment) }}" class="text-xs font-medium text-slate-400 hover:text-white">&larr; Back to {{ $shipment->shipment_number }}</a>
    <h1 class="text-2xl font-bold text-white mt-1">Edit Shipment <span class="font-mono text-rose-400">{{ $shipment->shipment_number }}</span></h1>
</div>

<form method="POST" action="{{ route('shipments.update', $shipment) }}" class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-6 space-y-5 max-w-3xl">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Carrier</label>
            <select name="carrier_id" class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
                @foreach($carriers as $carrier)
                    <option value="{{ $carrier->id }}" @selected(old('carrier_id', $shipment->carrier_id) == $carrier->id)>{{ $carrier->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Cargo Type</label>
            <select name="cargo_type" class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
                @foreach(['ELECTRONICS', 'PERISHABLE', 'TEXTILES', 'MACHINERY', 'GENERAL'] as $type)
                    <option value="{{ $type }}" @selected(old('cargo_type', $shipment->cargo_type) === $type)>{{ $type }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Weight (kg)</label>
            <input type="number" step="0.01" name="weight" value="{{ old('weight', $shipment->weight) }}" required class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
        </div>

        <div>
            <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Volume (m&sup3;)</label>
            <input type="number" step="0.01" name="volume" value="{{ old('volume', $shipment->volume) }}" required class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
        </div>

        <div>
            <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Expected Departure</label>
            <input type="datetime-local" name="expected_departure" value="{{ old('expected_departure', $shipment->expected_departure->format('Y-m-d\TH:i')) }}" required class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
        </div>

        <div>
            <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Expected Arrival</label>
            <input type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival', $shipment->expected_arrival->format('Y-m-d\TH:i')) }}" required class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
        </div>

        <div>
            <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Estimated Arrival (ETA)</label>
            <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival', optional($shipment->estimated_arrival)->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
        </div>
    </div>

    <div>
        <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Notes</label>
        <textarea name="notes" rows="3" class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">{{ old('notes', $shipment->notes) }}</textarea>
    </div>

    <div class="flex justify-end gap-3 pt-4 border-t border-[#3A1622]">
        <a href="{{ route('shipments.show', $shipment) }}" class="px-4 py-2 rounded-xl border border-[#4A1D2C] text-xs font-semibold text-slate-300 hover:bg-slate-800">Cancel</a>
        <button type="submit" class="px-5 py-2 rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-bold">Save Changes</button>
    </div>
</form>
@endsection
