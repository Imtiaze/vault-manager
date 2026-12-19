{{-- Mobile backdrop --}}
<div
    x-show="sidebarOpen"
    x-cloak
    x-transition.opacity
    @click="sidebarOpen = false"
    class="fixed inset-0 z-40 bg-black/70 backdrop-blur-xs lg:hidden"
></div>

<aside
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    class="fixed inset-y-0 left-0 z-50 w-64 bg-[#111114] border-r border-[#27272A] flex flex-col transition-transform duration-200 ease-out lg:translate-x-0"
>
    {{-- Brand --}}
    <div class="h-16 px-5 flex items-center justify-between border-b border-[#27272A]">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 group">
            <span class="h-8 w-8 rounded-lg bg-zinc-800 border border-zinc-700 flex items-center justify-center text-indigo-400">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </span>
            <span class="font-semibold tracking-tight text-zinc-100 group-hover:text-white">Vault Manage</span>
        </a>
        <button @click="sidebarOpen = false" class="lg:hidden text-zinc-400 hover:text-zinc-200 p-1">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
        <div class="space-y-1">
            <a
                href="{{ route('dashboard') }}"
                class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-zinc-800/80 text-white' : 'text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800/40' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                Dashboard
            </a>

            <a
                href="{{ route('spaces.index') }}"
                class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('spaces.index') ? 'bg-zinc-800/80 text-white' : 'text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800/40' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>
                Manage Spaces
            </a>

            <a
                href="{{ route('activity-logs.index') }}"
                class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('activity-logs.*') ? 'bg-zinc-800/80 text-white' : 'text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800/40' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Activity Logs
            </a>
        </div>

        {{-- Active Spaces --}}
        <div>
            <div class="px-3 mb-2 flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Spaces</span>
                <span class="text-[11px] text-zinc-600">{{ $sidebarSpaces->count() }}</span>
            </div>
            <div class="space-y-1">
                @foreach ($sidebarSpaces as $navSpace)
                    @php
                        $isCurrentSpace = isset($space) && $space->id === $navSpace->id;
                    @endphp
                    <a
                        href="{{ route('spaces.show', $navSpace) }}"
                        style="--space-color: {{ $navSpace->color_code }}"
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ $isCurrentSpace ? 'bg-zinc-800/90 text-white space-accent-left' : 'text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800/40' }}"
                    >
                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $navSpace->color_code }}"></span>
                        <span class="truncate">{{ $navSpace->name }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </nav>

    {{-- User Footer --}}
    <div class="p-3 border-t border-[#27272A] text-xs text-zinc-400 flex items-center justify-between">
        <div class="truncate">
            <div class="font-medium text-zinc-200 truncate">{{ auth()->user()?->name }}</div>
            <div class="text-zinc-500 truncate">{{ auth()->user()?->email }}</div>
        </div>
    </div>
</aside>
