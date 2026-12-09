<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CargoTrace') — Global Shipment Visibility</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    }
                }
            }
        }
    </script>
    @stack('styles')
</head>
<body class="bg-[#12060A] text-rose-50 font-sans antialiased min-h-screen">
@auth
    <div class="min-h-screen flex">
        <!-- Left Sidebar (Workspace / Administration / Inbox) -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-60 bg-[#18080E] border-r border-[#3A1622] flex flex-col transition-transform duration-200 -translate-x-full lg:translate-x-0">
            <!-- Brand -->
            <div class="h-14 px-5 flex items-center justify-between border-b border-[#3A1622]">
                <a href="{{ auth()->user()->isCustomer() ? route('shipments.index') : route('dashboard') }}" class="flex items-center gap-2.5">
                    <span class="w-7 h-7 rounded-lg bg-rose-500 text-white flex items-center justify-center shadow-[0_0_15px_rgba(244,63,94,0.4)]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="M12 3v4m0 10v4M3 12h4m10 0h4"/>
                        </svg>
                    </span>
                    <div>
                        <div class="font-bold text-white text-sm tracking-tight leading-none">CargoTrace</div>
                        <div class="font-mono text-[9px] text-rose-300/60 mt-0.5 tracking-widest">LOGISTICS SUITE</div>
                    </div>
                </a>
                <button type="button" onclick="toggleSidebar()" class="lg:hidden text-rose-200/70 hover:text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            @php
                $activeClass = 'border-l-4 border-rose-500 bg-rose-500/15 text-white font-semibold';
                $idleClass = 'border-l-4 border-transparent text-rose-200/65 hover:text-white hover:bg-rose-950/40 font-medium';
                $unreadCount = auth()->user()->appNotifications()->unread()->count();
            @endphp

            <nav class="flex-1 py-5 space-y-6 overflow-y-auto text-sm">
                <!-- WORKSPACE -->
                <div>
                    <div class="px-5 pb-2 font-mono text-[10px] font-semibold uppercase tracking-widest text-rose-300/50">Workspace</div>

                    @if(! auth()->user()->isCustomer())
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-5 py-2.5 transition {{ request()->routeIs('dashboard') ? $activeClass : $idleClass }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        Overview
                    </a>

                    <a href="{{ route('world-map') }}" class="flex items-center gap-3 px-5 py-2.5 transition {{ request()->routeIs('world-map') ? $activeClass : $idleClass }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Live Map
                    </a>
                    @endif

                    <a href="{{ route('shipments.index') }}" class="flex items-center gap-3 px-5 py-2.5 transition {{ request()->routeIs('shipments.*') ? $activeClass : $idleClass }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        {{ auth()->user()->isCustomer() ? 'My Shipments' : 'Shipments' }}
                    </a>

                    <a href="{{ route('exceptions.index') }}" class="flex items-center gap-3 px-5 py-2.5 transition {{ request()->routeIs('exceptions.*') ? $activeClass : $idleClass }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        Exceptions
                    </a>
                </div>

                @if(! auth()->user()->isCustomer())
                <!-- ADMINISTRATION -->
                <div>
                    <div class="px-5 pb-2 font-mono text-[10px] font-semibold uppercase tracking-widest text-rose-300/50">Administration</div>

                    <a href="{{ route('carriers.index') }}" class="flex items-center gap-3 px-5 py-2.5 transition {{ request()->routeIs('carriers.*') ? $activeClass : $idleClass }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        Carriers
                    </a>

                    <a href="{{ route('locations.index') }}" class="flex items-center gap-3 px-5 py-2.5 transition {{ request()->routeIs('locations.*') ? $activeClass : $idleClass }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Locations
                    </a>

                    @if(auth()->user()->isAdmin())
                    <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-5 py-2.5 transition {{ request()->routeIs('users.*') ? $activeClass : $idleClass }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        Users
                    </a>

                    <a href="{{ route('audit-logs.index') }}" class="flex items-center gap-3 px-5 py-2.5 transition {{ request()->routeIs('audit-logs.*') ? $activeClass : $idleClass }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        Audit Logs
                    </a>
                    @endif
                </div>
                @endif

                <!-- INBOX -->
                <div>
                    <div class="px-5 pb-2 font-mono text-[10px] font-semibold uppercase tracking-widest text-rose-300/50">Inbox</div>

                    <a href="{{ route('notifications.index') }}" class="flex items-center justify-between px-5 py-2.5 transition {{ request()->routeIs('notifications.*') ? $activeClass : $idleClass }}">
                        <span class="flex items-center gap-3">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            Notifications
                        </span>
                        @if($unreadCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-rose-500 text-white">{{ $unreadCount }}</span>
                        @endif
                    </a>
                </div>
            </nav>

            <!-- Bottom User Card -->
            <div class="p-4 border-t border-[#3A1622] bg-[#14060B] flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                    <div class="font-mono text-[10px] uppercase text-rose-400 mt-0.5">{{ auth()->user()->role->value }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Sign out" class="p-2 rounded-lg border border-[#3A1622] bg-[#220B13] hover:bg-rose-950 text-rose-200 hover:text-white transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 lg:pl-60 flex flex-col min-w-0">
            <header class="sticky top-0 z-30 h-14 bg-[#18080E]/90 backdrop-blur border-b border-[#3A1622] px-4 sm:px-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <button type="button" onclick="toggleSidebar()" class="lg:hidden p-1.5 rounded-lg text-rose-200/70 hover:text-white hover:bg-rose-950/60">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <span class="text-xs font-semibold text-rose-100">@yield('title', 'Workspace')</span>
                </div>

                <div class="flex items-center gap-3">
                    <span class="font-mono text-[10px] tracking-wider text-rose-200/70 px-2.5 py-1 rounded-full bg-[#220B13] border border-[#3A1622] uppercase hidden sm:inline-block">
                        {{ config('cargotrace.main_route') }} &bull; {{ config('cargotrace.delay_threshold_hours') }}H
                    </span>
                </div>
            </header>

            <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-7">
                @if(session('success'))
                    <div class="mb-5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-300">
                        {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-5 rounded-xl bg-rose-500/15 border border-rose-500/40 px-4 py-3 text-sm text-rose-200">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
@else
    @yield('content')
@endauth

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (sidebar) sidebar.classList.toggle('-translate-x-full');
}
</script>
@stack('scripts')
</body>
</html>
