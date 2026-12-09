@extends('layouts.app')

@section('title', 'User Management')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white tracking-tight">User management</h1>
        <p class="text-xs text-slate-400 mt-1">{{ $counts['admin'] }} admin &middot; {{ $counts['operator'] }} operator &middot; {{ $counts['customer'] }} customer</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name or email"
                class="rounded-xl bg-[#1E0B12] border border-[#3A1622] px-3.5 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-rose-400">
            <select name="role" onchange="this.form.submit()" class="rounded-xl bg-[#1E0B12] border border-[#3A1622] px-3 py-2 text-xs text-slate-200 focus:outline-none">
                <option value="">all</option>
                <option value="admin" @selected(request('role') === 'admin')>admin</option>
                <option value="operator" @selected(request('role') === 'operator')>operator</option>
                <option value="customer" @selected(request('role') === 'customer')>customer</option>
            </select>
        </form>
        <button type="button" onclick="document.getElementById('add-user-panel').classList.toggle('hidden')"
            class="px-4 py-2 rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-bold transition">
            + Add user
        </button>
    </div>
</div>

<form id="add-user-panel" method="POST" action="{{ route('users.store') }}" class="hidden mb-6 rounded-2xl bg-[#1E0B12] border border-rose-400/30 p-5 grid grid-cols-1 sm:grid-cols-5 gap-3">
    @csrf
    <input type="text" name="name" required placeholder="Full Name *" class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
    <input type="email" name="email" required placeholder="Email *" class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
    <input type="password" name="password" required placeholder="Password (min 8) *" class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
    <select name="role" required class="rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3 py-2 text-xs text-white">
        <option value="operator">operator</option>
        <option value="customer">customer</option>
        <option value="admin">admin</option>
    </select>
    <button type="submit" class="rounded-xl bg-rose-500 hover:bg-rose-400 text-white text-xs font-bold px-4 py-2">Create User</button>
</form>

<div class="rounded-2xl bg-[#1E0B12] border border-[#3A1622] overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-[#3A1622] text-sm">
            <thead class="text-[11px] font-mono uppercase tracking-wider text-slate-400 bg-[#16070C]">
                <tr>
                    <th class="px-6 py-3.5 text-left">Name</th>
                    <th class="px-6 py-3.5 text-left">Email</th>
                    <th class="px-6 py-3.5 text-left">Role</th>
                    <th class="px-6 py-3.5 text-left">Status</th>
                    <th class="px-6 py-3.5 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#3A1622]/70">
                @foreach($users as $user)
                <tr class="hover:bg-slate-800/30 transition">
                    <td class="px-6 py-4 font-medium text-white">
                        {{ $user->name }}
                        @if($user->id === auth()->id())
                            <span class="ml-1.5 font-mono text-[10px] text-slate-400">YOU</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 font-mono text-xs text-slate-400">{{ $user->email }}</td>
                    <td class="px-6 py-4">
                        @php
                            $roleBadge = match($user->role->value) {
                                'admin' => 'bg-amber-500/15 text-amber-400 border-amber-500/30',
                                'operator' => 'bg-sky-500/15 text-sky-400 border-sky-500/30',
                                default => 'bg-slate-700/40 text-slate-300 border-slate-600/50',
                            };
                        @endphp
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-semibold uppercase border {{ $roleBadge }}">
                            {{ $user->role->value }}
                        </span>
                    </td>
                    <td class="px-6 py-4 font-mono text-xs font-semibold {{ $user->is_active ? 'text-emerald-400' : 'text-rose-400' }}">
                        {{ $user->is_active ? 'ACTIVE' : 'INACTIVE' }}
                    </td>
                    <td class="px-6 py-4 text-right">
                        @if($user->id !== auth()->id())
                        <form method="POST" action="{{ route('users.toggle', $user) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="px-3 py-1 rounded-lg border border-[#4A1D2C] bg-[#270F18] hover:border-rose-400 text-xs font-medium text-slate-200 transition">
                                {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                        @else
                        <span class="font-mono text-[11px] text-slate-500">&mdash;</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
