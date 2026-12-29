<header
    style="padding-top: env(safe-area-inset-top);"
    class="vault-glass border-b vault-border sticky top-0 z-30"
>
    <div class="h-14 md:h-16 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
            {{-- Tablet drawer toggle (hidden on mobile where bottom nav is used, hidden on desktop where sidebar is fixed) --}}
            <button
                @click="sidebarOpen = true"
                type="button"
                class="hidden md:inline-flex lg:hidden p-2 rounded-lg vault-text-secondary hover:vault-text vault-inner transition min-h-[44px] min-w-[44px] items-center justify-center"
                aria-label="Open menu"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            {{-- Desktop sidebar toggle --}}
            <button
                @click="toggleSidebarDesktop()"
                type="button"
                :title="sidebarHidden ? 'Show Sidebar' : 'Hide Sidebar'"
                class="hidden lg:inline-flex p-2 rounded-lg vault-text-secondary hover:vault-text vault-inner transition items-center justify-center cursor-pointer"
                aria-label="Toggle sidebar"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            {{-- Mobile back button when inside a Space --}}
            @isset($space)
                <a
                    href="{{ route('dashboard') }}"
                    class="md:hidden inline-flex items-center justify-center min-h-[44px] min-w-[44px] -ml-2 rounded-lg vault-text-secondary hover:vault-text"
                    aria-label="Back to Dashboard"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </a>
            @endisset

            <div class="flex items-center gap-2 text-sm min-w-0">
                <a href="{{ route('dashboard') }}" class="vault-text-muted hover:vault-text-secondary transition hidden sm:inline">Vault</a>
                @isset($space)
                    <span class="vault-text-muted hidden sm:inline">/</span>
                    <span
                        style="--space-color: {{ $space->color_code }}"
                        class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md text-xs font-medium space-badge truncate"
                    >
                        <span class="w-2 h-2 rounded-full opacity-85" style="background-color: {{ $space->color_code }}"></span>
                        {{ $space->name }}
                    </span>
                @else
                    <span class="vault-text-muted hidden sm:inline">/</span>
                    <span class="vault-text font-medium truncate">@yield('page_title', 'Dashboard')</span>
                @endisset
            </div>
        </div>

        <div class="flex items-center gap-2">
            {{-- Global Search Trigger (Ctrl+K) --}}
            <button
                @click="$store.search.show()"
                type="button"
                class="h-10 md:h-9 px-2.5 md:px-3 flex items-center gap-2 rounded-lg vault-btn cursor-pointer text-xs"
                title="Quick Search (Ctrl+K)"
                aria-label="Quick Search"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <span class="hidden sm:inline vault-text-secondary">Search</span>
                <kbd class="hidden lg:inline-block px-1.5 py-0.5 text-[10px] font-mono rounded vault-inner border vault-border vault-text-muted">Ctrl+K</kbd>
            </button>

            @yield('topbar_actions')

            {{-- Soft Dark / Light Toggle --}}
            <button
                @click="$store.theme.toggle()"
                type="button"
                class="h-10 w-10 md:h-9 md:w-9 flex items-center justify-center rounded-lg vault-btn cursor-pointer"
                :title="$store.theme.mode === 'dark' ? 'Switch to Soft Light mode' : 'Switch to Soft Dark mode'"
                aria-label="Toggle theme"
            >
                <svg x-show="$store.theme.mode === 'dark'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <svg x-show="$store.theme.mode === 'light'" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                </svg>
            </button>

            <form method="POST" action="{{ route('logout') }}" class="hidden md:block">
                @csrf
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg text-xs font-medium vault-btn cursor-pointer"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    Logout
                </button>
            </form>
        </div>
    </div>
</header>
