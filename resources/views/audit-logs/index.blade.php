@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white tracking-tight">Audit logs</h1>
        <p class="text-xs text-slate-400 mt-1">Immutable system activity trail for compliance and security.</p>
    </div>

    <form method="GET" action="{{ route('audit-logs.index') }}" class="flex items-center gap-2">
        <select name="action" onchange="this.form.submit()" class="rounded-xl bg-[#1E0B12] border border-[#3A1622] px-3 py-2 text-xs text-slate-200">
            <option value="">All actions</option>
            @foreach($actions as $act)
                <option value="{{ $act }}" @selected(request('action') === $act)>{{ $act }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-[#3A1622] text-xs">
            <thead class="bg-[#16070C] font-mono text-[11px] uppercase tracking-wider text-slate-400">
                <tr>
                    <th class="px-5 py-3.5 text-left">Timestamp</th>
                    <th class="px-5 py-3.5 text-left">Actor</th>
                    <th class="px-5 py-3.5 text-left">Action</th>
                    <th class="px-5 py-3.5 text-left">Entity</th>
                    <th class="px-5 py-3.5 text-left">Payload</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#3A1622]/70">
                @forelse($logs as $log)
                <tr class="hover:bg-slate-800/30 transition">
                    <td class="px-5 py-3.5 font-mono text-slate-400 whitespace-nowrap">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                    <td class="px-5 py-3.5 text-slate-200">{{ $log->actor?->name ?? 'System' }}</td>
                    <td class="px-5 py-3.5">
                        <span class="px-2 py-0.5 rounded font-mono text-[10px] font-bold bg-rose-500/10 text-rose-400">{{ $log->action }}</span>
                    </td>
                    <td class="px-5 py-3.5 font-mono text-slate-300">{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                    <td class="px-5 py-3.5 font-mono text-[11px] text-slate-400 max-w-md truncate">
                        {{ json_encode($log->new_values ?? $log->old_values ?? []) }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-5 py-10 text-center text-slate-500">No audit logs recorded.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $logs->links() }}
</div>
@endsection
