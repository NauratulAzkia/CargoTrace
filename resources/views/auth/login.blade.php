@extends('layouts.app')

@section('title', 'Sign In')

@section('content')
<div class="min-h-screen grid grid-cols-1 lg:grid-cols-2 bg-[#12060A]">
    <!-- Left Maroon Mission Control Showcase -->
    <div class="hidden lg:flex flex-col justify-between p-12 border-r border-[#3A1622] bg-gradient-to-br from-[#240A13] via-[#15070C] to-[#12060A]">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-lg bg-rose-500 text-white flex items-center justify-center shadow-[0_0_20px_rgba(244,63,94,0.4)]">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="M12 3v4m0 10v4M3 12h4m10 0h4"/>
                </svg>
            </span>
            <div>
                <div class="font-bold text-white text-lg leading-none">CargoTrace</div>
                <div class="font-mono text-[10px] tracking-widest text-rose-200/60 mt-1">GLOBAL SHIPMENT VISIBILITY</div>
            </div>
        </div>

        <div class="max-w-lg space-y-6">
            <div>
                <h1 class="text-4xl font-bold text-white tracking-tight leading-tight">
                    Southeast Asia &rarr; Europe<br>
                    <span class="text-rose-400">mission control.</span>
                </h1>
                <p class="text-rose-200/70 text-sm mt-4 leading-relaxed">
                    Track consignments from Southeast Asian ports to European gateway hubs &mdash; append-only tracking history, {{ config('cargotrace.delay_threshold_hours') }}-hour delay detection, and {{ config('cargotrace.primary_exception_focus') }} exception triage.
                </p>
            </div>

            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-[#1E0B12] border border-[#3A1622] text-xs font-mono">
                    <span class="text-rose-200/60">CORRIDOR</span>
                    <span class="text-white font-semibold">{{ strtoupper(config('cargotrace.main_route')) }}</span>
                </div>
                <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-[#1E0B12] border border-[#3A1622] text-xs font-mono">
                    <span class="text-rose-200/60">DELAY THRESHOLD</span>
                    <span class="text-white font-semibold">{{ config('cargotrace.delay_threshold_hours') }} HOURS</span>
                </div>
                <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-[#1E0B12] border border-[#3A1622] text-xs font-mono">
                    <span class="text-rose-200/60">FOCUS EXCEPTION</span>
                    <span class="text-white font-semibold">{{ config('cargotrace.primary_exception_focus') }}</span>
                </div>
            </div>
        </div>

        <div class="font-mono text-[11px] text-rose-300/45 tracking-wider">
            UAS WEB PROGRAMMING 2 &middot; CARGOTRACE PLATFORM
        </div>
    </div>

    <!-- Right Sign In Card -->
    <div class="flex items-center justify-center p-6 sm:p-12">
        <div class="w-full max-w-md rounded-2xl bg-[#1E0B12] border border-[#3A1622] p-8 shadow-2xl">
            <h2 class="text-xl font-bold text-white">Sign in</h2>
            <p class="text-xs text-rose-200/60 mt-1">Operator and admin consoles, plus customer self-service tracking.</p>

            @if($errors->any())
                <div class="mt-4 rounded-xl bg-rose-500/15 border border-rose-500/40 px-3.5 py-2.5 text-xs text-rose-200">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="block font-mono text-[11px] uppercase tracking-wider text-rose-200/65 mb-1.5">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="you@cargotrace.test" required autofocus
                        class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3.5 py-2.5 text-sm text-white placeholder-rose-300/35 focus:outline-none focus:border-rose-400">
                </div>

                <div>
                    <label class="block font-mono text-[11px] uppercase tracking-wider text-rose-200/65 mb-1.5">Password</label>
                    <input type="password" name="password" id="password" placeholder="••••••••" required
                        class="w-full rounded-xl bg-[#270F18] border border-[#4A1D2C] px-3.5 py-2.5 text-sm text-white placeholder-rose-300/35 focus:outline-none focus:border-rose-400">
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-rose-500 hover:bg-rose-400 text-white font-semibold text-sm transition shadow-[0_0_20px_rgba(244,63,94,0.3)]">
                    Sign in to console &rarr;
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
