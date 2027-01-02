{{-- Mobile backdrop --}}
<div
    x-show="sidebarOpen"
    x-cloak
    x-transition.opacity
    @click="sidebarOpen = false"
    class="fixed inset-0 z-40 bg-black/50 backdrop-blur-xs lg:hidden"
></div>

<aside
    :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full', sidebarHidden ? 'lg:-translate-x-full' : 'lg:translate-x-0']"
    class="fixed inset-y-0 left-0 z-50 w-64 vault-surface border-r vault-border flex flex-col transition-transform duration-200 ease-out"
>
    {{-- Brand --}}
    <div class="h-16 px-5 flex items-center justify-between border-b vault-border">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 group">
            <span class="h-8 w-8 rounded-lg vault-inner border vault-border flex items-center justify-center text-indigo-400">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </span>
            <span class="font-semibold tracking-tight vault-text">Vault Manage</span>
        </a>
        <button @click="sidebarOpen = false" class="lg:hidden vault-text-secondary hover:vault-text p-1 cursor-pointer" aria-label="Close sidebar">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
        <button @click="toggleSidebarDesktop()" title="Hide Sidebar" class="hidden lg:inline-flex vault-text-muted hover:vault-text p-1.5 rounded-lg hover:bg-white/5 transition cursor-pointer" aria-label="Hide sidebar">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
            </svg>
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
        <div class="space-y-1">
            <a
                href="{{ route('dashboard') }}"
                class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'vault-inner vault-text' : 'vault-text-secondary hover:vault-text hover:bg-white/5' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                Dashboard
            </a>

            <a
                href="{{ route('spaces.index') }}"
                class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('spaces.index') ? 'vault-inner vault-text' : 'vault-text-secondary hover:vault-text hover:bg-white/5' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>
                Manage Spaces
            </a>

            <a
                href="{{ route('activity-logs.index') }}"
                class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('activity-logs.*') ? 'vault-inner vault-text' : 'vault-text-secondary hover:vault-text hover:bg-white/5' }}"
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
                <span class="text-[11px] font-semibold uppercase tracking-wider vault-text-muted">Spaces</span>
                <span class="text-[11px] vault-text-muted">{{ $sidebarSpaces->count() }}</span>
            </div>
            <div class="space-y-1">
                @foreach ($sidebarSpaces as $navSpace)
                    @php
                        $isCurrentSpace = isset($space) && $space->id === $navSpace->id;
                    @endphp
                    <a
                        href="{{ route('spaces.show', $navSpace) }}"
                        style="--space-color: {{ $navSpace->color_code }}"
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ $isCurrentSpace ? 'vault-inner vault-text space-accent-left' : 'vault-text-secondary hover:vault-text hover:bg-white/5' }}"
                    >
                        <span class="w-2.5 h-2.5 rounded-full shrink-0 opacity-85" style="background-color: {{ $navSpace->color_code }}"></span>
                        <span class="truncate">{{ $navSpace->name }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </nav>

    {{-- User Footer --}}
    <div class="p-3 border-t vault-border text-xs flex items-center justify-between gap-2">
        <div class="min-w-0">
            <div class="font-medium vault-text truncate">{{ auth()->user()?->name }}</div>
            <div class="vault-text-muted truncate">{{ auth()->user()?->email }}</div>
        </div>
        <a
            href="{{ route('account.password.edit') }}"
            title="Profile & Security"
            class="p-1.5 rounded-lg vault-btn shrink-0"
        >
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
            </svg>
        </a>
    </div>
</aside>
