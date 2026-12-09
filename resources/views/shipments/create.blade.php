@extends('layouts.app')

@section('title', 'Create Shipment')

@section('content')
<div class="mb-6">
    <a href="{{ route('shipments.index') }}" class="text-xs font-medium text-slate-400 hover:text-white">&larr; All shipments</a>
    <h1 class="text-2xl font-bold text-white mt-1 tracking-tight">Create New Shipment</h1>
</div>

<form method="POST" action="{{ route('shipments.store') }}" class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-6 space-y-6">
    @csrf
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Customer</label>
            <select name="customer_id" required class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
                <option value="">Select Customer</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->company_name ?? $customer->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Carrier</label>
            <select name="carrier_id" required class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
                @foreach($carriers as $carrier)
                    <option value="{{ $carrier->id }}" @selected(old('carrier_id') == $carrier->id)>{{ $carrier->name }} ({{ $carrier->type }})</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Cargo Type</label>
            <select name="cargo_type" required class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
                @foreach(['ELECTRONICS', 'PERISHABLE', 'TEXTILES', 'MACHINERY', 'GENERAL'] as $type)
                    <option value="{{ $type }}" @selected(old('cargo_type') === $type)>{{ $type }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Origin</label>
            <select name="origin_id" required class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @selected(old('origin_id') == $loc->id)>[{{ $loc->code }}] {{ $loc->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Destination</label>
            <select name="destination_id" required class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @selected(old('destination_id') == $loc->id)>[{{ $loc->code }}] {{ $loc->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Weight (kg)</label>
                <input type="number" step="0.01" name="weight" value="{{ old('weight', '1000') }}" required class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Volume (m&sup3;)</label>
                <input type="number" step="0.01" name="volume" value="{{ old('volume', '10') }}" required class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
            </div>
        </div>

        <div>
            <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Expected Departure</label>
            <input type="datetime-local" name="expected_departure" value="{{ old('expected_departure') }}" required class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
        </div>

        <div>
            <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Expected Arrival</label>
            <input type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival') }}" required class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
        </div>

        <div>
            <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Estimated Arrival</label>
            <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival') }}" class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">
        </div>
    </div>

    <div>
        <label class="block font-mono text-[11px] uppercase tracking-wider text-slate-400 mb-1.5">Notes</label>
        <textarea name="notes" rows="2" class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-sm text-white">{{ old('notes') }}</textarea>
    </div>

    <div class="border-t border-[#3A1622] pt-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-sm font-bold text-white">Cargo Manifest Items</h2>
            <button type="button" onclick="addItemRow()" class="px-3 py-1.5 rounded-lg bg-[#270F18] border border-[#4A1D2C] hover:border-rose-400 text-xs font-semibold text-slate-200">
                + Add Item
            </button>
        </div>
        <div id="items-container" class="space-y-2.5">
            <div class="grid grid-cols-1 md:grid-cols-6 gap-2 bg-[#270F18] p-3 rounded-xl border border-[#3A1622]">
                <input type="text" name="items[0][sku]" placeholder="SKU" class="rounded-lg bg-[#16070C] border border-[#4A1D2C] px-2.5 py-1.5 text-xs text-white">
                <input type="text" name="items[0][name]" placeholder="Item Name *" required class="rounded-lg bg-[#16070C] border border-[#4A1D2C] px-2.5 py-1.5 text-xs text-white md:col-span-2">
                <input type="number" name="items[0][quantity]" placeholder="Qty *" min="1" value="10" required class="rounded-lg bg-[#16070C] border border-[#4A1D2C] px-2.5 py-1.5 text-xs text-white">
                <input type="text" name="items[0][unit]" placeholder="Unit *" value="CTN" required class="rounded-lg bg-[#16070C] border border-[#4A1D2C] px-2.5 py-1.5 text-xs text-white">
                <div class="flex gap-2">
                    <input type="number" step="0.01" name="items[0][weight]" placeholder="Weight *" value="100" required class="w-full rounded-lg bg-[#16070C] border border-[#4A1D2C] px-2.5 py-1.5 text-xs text-white">
                    <input type="text" name="items[0][hs_code]" placeholder="HS Code" class="w-24 rounded-lg bg-[#16070C] border border-[#4A1D2C] px-2.5 py-1.5 text-xs text-white">
                </div>
            </div>
        </div>
    </div>

    <div class="flex justify-end gap-3 pt-4 border-t border-[#3A1622]">
        <a href="{{ route('shipments.index') }}" class="px-4 py-2 rounded-xl border border-[#4A1D2C] text-xs font-semibold text-slate-300 hover:bg-slate-800">Cancel</a>
        <button type="submit" class="px-5 py-2 rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-bold">Create Shipment</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
let itemIndex = 1;
function addItemRow() {
    const container = document.getElementById('items-container');
    const row = document.createElement('div');
    row.className = 'grid grid-cols-1 md:grid-cols-6 gap-2 bg-[#270F18] p-3 rounded-xl border border-[#3A1622]';
    row.innerHTML = `
        <input type="text" name="items[${itemIndex}][sku]" placeholder="SKU" class="rounded-lg bg-[#16070C] border border-[#4A1D2C] px-2.5 py-1.5 text-xs text-white">
        <input type="text" name="items[${itemIndex}][name]" placeholder="Item Name *" required class="rounded-lg bg-[#16070C] border border-[#4A1D2C] px-2.5 py-1.5 text-xs text-white md:col-span-2">
        <input type="number" name="items[${itemIndex}][quantity]" placeholder="Qty *" min="1" value="1" required class="rounded-lg bg-[#16070C] border border-[#4A1D2C] px-2.5 py-1.5 text-xs text-white">
        <input type="text" name="items[${itemIndex}][unit]" placeholder="Unit *" value="CTN" required class="rounded-lg bg-[#16070C] border border-[#4A1D2C] px-2.5 py-1.5 text-xs text-white">
        <div class="flex gap-2">
            <input type="number" step="0.01" name="items[${itemIndex}][weight]" placeholder="Weight *" required class="w-full rounded-lg bg-[#16070C] border border-[#4A1D2C] px-2.5 py-1.5 text-xs text-white">
            <input type="text" name="items[${itemIndex}][hs_code]" placeholder="HS Code" class="w-24 rounded-lg bg-[#16070C] border border-[#4A1D2C] px-2.5 py-1.5 text-xs text-white">
        </div>
    `;
    container.appendChild(row);
    itemIndex++;
}
</script>
@endpush
