<header class="h-16 bg-[#111114]/80 backdrop-blur-md border-b border-[#27272A] sticky top-0 z-30 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
    <div class="flex items-center gap-3 min-w-0">
        <button
            @click="sidebarOpen = true"
            type="button"
            class="lg:hidden p-2 rounded-lg text-zinc-400 hover:text-white hover:bg-zinc-800 transition"
            aria-label="Open menu"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <div class="flex items-center gap-2 text-sm min-w-0">
            <a href="{{ route('dashboard') }}" class="text-zinc-500 hover:text-zinc-300 transition hidden sm:inline">Vault</a>
            @isset($space)
                <span class="text-zinc-600 hidden sm:inline">/</span>
                <span
                    style="--space-color: {{ $space->color_code }}"
                    class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md text-xs font-medium space-badge truncate"
                >
                    <span class="w-2 h-2 rounded-full" style="background-color: {{ $space->color_code }}"></span>
                    {{ $space->name }}
                </span>
            @else
                <span class="text-zinc-600 hidden sm:inline">/</span>
                <span class="text-zinc-200 font-medium truncate">@yield('page_title', 'Dashboard')</span>
            @endisset
        </div>
    </div>

    <div class="flex items-center gap-3">
        @yield('topbar_actions')

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium text-zinc-300 bg-zinc-900 border border-[#27272A] hover:bg-zinc-800 hover:text-white transition cursor-pointer"
            >
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                Logout
            </button>
        </form>
    </div>
</header>
