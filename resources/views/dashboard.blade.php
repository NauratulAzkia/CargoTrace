@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white tracking-tight">Delay performance</h1>
        <p class="text-xs text-slate-400 mt-1">All consignments &middot; {{ config('cargotrace.main_route') }} &middot; delayed when more than {{ $thresholdHours }}h late</p>
    </div>
    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#1E0B12] border border-[#3A1622] hover:border-[#4A1D2C] text-xs font-medium text-slate-300 transition self-start sm:self-auto">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        Refresh
    </a>
</div>

<!-- 4 KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="rounded-2xl bg-[#1E0B12] border border-rose-400/40 p-5 shadow-[0_0_25px_rgba(244,63,94,0.06)]">
        <div class="flex items-start justify-between">
            <div>
                <div class="font-mono text-[11px] uppercase tracking-wider text-slate-400">On-Time Delivery Rate</div>
                <div class="font-mono text-[10px] text-rose-400 mt-0.5">PRIMARY KPI</div>
            </div>
            <span class="text-rose-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
            </span>
        </div>
        <div class="text-3xl font-bold font-mono text-rose-400 mt-4">{{ $kpis['on_time_delivery_rate'] }}<span class="text-lg font-normal text-slate-400 ml-0.5">%</span></div>
        <div class="text-xs text-slate-400 mt-2">{{ $kpis['delivered_shipments'] }} delivered &middot; within {{ $thresholdHours }}h tolerance</div>
    </div>

    <div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5">
        <div class="flex items-start justify-between">
            <div class="font-mono text-[11px] uppercase tracking-wider text-slate-400">Average Delay Duration</div>
            <span class="text-amber-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </span>
        </div>
        <div class="text-3xl font-bold font-mono text-amber-400 mt-5">{{ $avgDelayHours }}<span class="text-lg font-normal text-slate-400 ml-0.5">h</span></div>
        <div class="text-xs text-slate-400 mt-2">Mean delay of late shipments</div>
    </div>

    <div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5">
        <div class="flex items-start justify-between">
            <div class="font-mono text-[11px] uppercase tracking-wider text-slate-400">Delayed Shipments</div>
            <span class="text-rose-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </span>
        </div>
        <div class="text-3xl font-bold font-mono text-rose-500 mt-5">{{ $kpis['delayed_shipments'] }}<span class="text-lg font-normal text-slate-400">/{{ $kpis['total_shipments'] }}</span></div>
        <div class="text-xs text-slate-400 mt-2">{{ $kpis['active_shipments'] }} active &middot; {{ $kpis['open_exceptions_count'] }} open exception tickets</div>
    </div>

    <div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5">
        <div class="flex items-start justify-between">
            <div class="font-mono text-[11px] uppercase tracking-wider text-slate-400">Customs-Hold Impact</div>
            <span class="text-amber-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </span>
        </div>
        <div class="text-3xl font-bold font-mono text-amber-400 mt-5">{{ $customsAvgDelayHours }}<span class="text-sm font-normal text-slate-400 ml-1">h avg</span></div>
        <div class="text-xs text-slate-400 mt-2">{{ $customsExceptions->count() }} CUSTOMS_HOLD tickets ({{ $kpis['customs_hold_count'] }} open)</div>
    </div>
</div>

<!-- Row 1 Charts: Delay Distribution & Exception Breakdown -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6">
    <div class="lg:col-span-7 rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-bold text-white">Delay distribution</h2>
            <span class="font-mono text-[11px] text-slate-400">THRESHOLD {{ $thresholdHours }}H</span>
        </div>
        <div class="h-60">
            <canvas id="delayDistChart"></canvas>
        </div>
    </div>

    <div class="lg:col-span-5 rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-bold text-white">Exception breakdown</h2>
            <span class="font-mono text-[11px] text-slate-400">{{ config('cargotrace.primary_exception_focus') }} = FOCUS</span>
        </div>
        <div class="h-60">
            <canvas id="exceptionBreakdownChart"></canvas>
        </div>
    </div>
</div>

<!-- Row 2: Average Delay by Carrier + Lifecycle Status + Most Delayed Top 5 -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-bold text-white">Average delay by carrier</h2>
            <span class="font-mono text-[11px] text-slate-400">HOURS</span>
        </div>
        <div class="h-56">
            <canvas id="carrierDelayChart"></canvas>
        </div>
    </div>

    <div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-bold text-white">Lifecycle status</h2>
            <span class="font-mono text-[11px] text-slate-400">5 STAGES</span>
        </div>
        <div class="h-56">
            <canvas id="lifecycleChart"></canvas>
        </div>
    </div>

    <div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-bold text-white">Most delayed</h2>
            <span class="font-mono text-[11px] text-slate-400">TOP 5</span>
        </div>
        <div class="space-y-2.5">
            @forelse($mostDelayed as $item)
                <a href="{{ route('shipments.show', $item) }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-[#270F18] border border-[#3A1622] hover:border-rose-400/50 transition">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="font-mono text-xs font-bold text-rose-400">{{ $item->shipment_number }}</span>
                        <span class="font-mono text-[11px] text-slate-400 truncate">{{ $item->origin->code }} &rarr; {{ $item->destination->code }}</span>
                    </div>
                    <span class="font-mono text-xs font-bold text-rose-400 shrink-0">+{{ round($item->delay_minutes / 60, 0) }}h</span>
                </a>
            @empty
                <div class="text-xs text-slate-500 py-8 text-center">No delayed shipments detected.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
Chart.defaults.color = '#94a3b8';
Chart.defaults.font.family = '"JetBrains Mono", Inter, monospace';
Chart.defaults.font.size = 11;

const gridColor = 'rgba(148, 163, 184, 0.08)';

// 1. Delay distribution
const distData = @json($delayDistribution);
new Chart(document.getElementById('delayDistChart'), {
    type: 'bar',
    data: {
        labels: Object.keys(distData),
        datasets: [{
            data: Object.values(distData),
            backgroundColor: ['#22c55e', '#f59e0b', '#ff3b30', '#ff3b30', '#ff3b30'],
            borderRadius: 6,
            barPercentage: 0.55,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: gridColor } }
        }
    }
});

// 2. Exception breakdown (Horizontal Stacked Bar)
const excData = @json($exceptionBreakdown);
const excLabels = Object.keys(excData);
new Chart(document.getElementById('exceptionBreakdownChart'), {
    type: 'bar',
    data: {
        labels: excLabels,
        datasets: [
            {
                label: 'Open',
                data: excLabels.map(l => excData[l].open),
                backgroundColor: excLabels.map(l => l === 'Customs Hold' ? '#f59e0b' : '#0ea5e9'),
                borderRadius: 4,
            },
            {
                label: 'Resolved',
                data: excLabels.map(l => excData[l].resolved),
                backgroundColor: '#334155',
                borderRadius: 4,
            }
        ]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'top', labels: { boxWidth: 10 } } },
        scales: {
            x: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: gridColor } },
            y: { stacked: true, grid: { display: false } }
        }
    }
});

// 3. Average delay by carrier
const carrierData = @json($carrierDelayChart);
const carrierVals = Object.values(carrierData);
new Chart(document.getElementById('carrierDelayChart'), {
    type: 'bar',
    data: {
        labels: Object.keys(carrierData),
        datasets: [{
            data: carrierVals,
            backgroundColor: carrierVals.map(v => v > {{ $thresholdHours }} ? '#ff3b30' : '#fb7185'),
            borderRadius: 5,
            barPercentage: 0.6,
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { beginAtZero: true, grid: { color: gridColor } },
            y: { grid: { display: false } }
        }
    }
});

// 4. Lifecycle status donut
const statusData = @json($statusChartData);
new Chart(document.getElementById('lifecycleChart'), {
    type: 'doughnut',
    data: {
        labels: Object.keys(statusData),
        datasets: [{
            data: Object.values(statusData),
            backgroundColor: ['#64748b', '#38bdf8', '#2563eb', '#fb7185', '#22c55e'],
            borderColor: '#1E0B12',
            borderWidth: 3
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '62%',
        plugins: {
            legend: { position: 'right', labels: { boxWidth: 10, padding: 12 } }
        }
    }
});
</script>
@endpush
