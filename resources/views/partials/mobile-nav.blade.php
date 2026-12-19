<div x-data="{ spacesSheet: false, moreSheet: false }" class="md:hidden">
    {{-- Fixed Translucent Bottom Navigation Bar --}}
    <nav
        aria-label="Mobile Navigation"
        style="padding-bottom: env(safe-area-inset-bottom);"
        class="fixed bottom-0 inset-x-0 z-40 vault-surface/90 backdrop-blur-md border-t vault-border"
    >
        <div class="grid grid-cols-4 h-16">
            {{-- Dashboard --}}
            <a
                href="{{ route('dashboard') }}"
                class="flex flex-col items-center justify-center gap-1 min-h-[44px] text-[11px] font-medium transition {{ request()->routeIs('dashboard') ? 'vault-text' : 'vault-text-secondary' }}"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                <span>Dashboard</span>
            </a>

            {{-- Spaces Switcher --}}
            <button
                @click="moreSheet = false; spacesSheet = true"
                type="button"
                class="flex flex-col items-center justify-center gap-1 min-h-[44px] text-[11px] font-medium transition cursor-pointer {{ isset($space) || request()->routeIs('spaces.*') ? 'vault-text' : 'vault-text-secondary' }}"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>
                <span>Spaces</span>
            </button>

            {{-- Activity --}}
            <a
                href="{{ route('activity-logs.index') }}"
                class="flex flex-col items-center justify-center gap-1 min-h-[44px] text-[11px] font-medium transition {{ request()->routeIs('activity-logs.*') ? 'vault-text' : 'vault-text-secondary' }}"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Activity</span>
            </a>

            {{-- More / Settings --}}
            <button
                @click="spacesSheet = false; moreSheet = true"
                type="button"
                class="flex flex-col items-center justify-center gap-1 min-h-[44px] text-[11px] font-medium vault-text-secondary transition cursor-pointer"
            >
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                </svg>
                <span>More</span>
            </button>
        </div>
    </nav>

    {{-- Space Switcher Bottom Sheet --}}
    <div
        x-show="spacesSheet"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-end bg-black/60 backdrop-blur-xs"
    >
        <div
            @click.outside="spacesSheet = false"
            style="padding-bottom: calc(1.25rem + env(safe-area-inset-bottom));"
            class="w-full vault-surface border-t vault-border rounded-t-2xl p-5 space-y-4 max-h-[80dvh] overflow-y-auto"
        >
            <div class="w-10 h-1 rounded-full bg-zinc-600/50 mx-auto"></div>
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold vault-text">Switch Space</h2>
                <a href="{{ route('spaces.index') }}" class="text-xs font-medium text-indigo-400 min-h-[44px] flex items-center">Manage Spaces</a>
            </div>

            <div class="space-y-2">
                @foreach ($sidebarSpaces as $navSpace)
                    @php
                        $isCurrent = isset($space) && $space->id === $navSpace->id;
                    @endphp
                    <a
                        href="{{ route('spaces.show', $navSpace) }}"
                        style="--space-color: {{ $navSpace->color_code }}"
                        class="flex items-center justify-between px-4 min-h-[48px] rounded-xl border vault-border transition {{ $isCurrent ? 'vault-inner space-accent-left' : 'vault-canvas' }}"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-3 h-3 rounded-full shrink-0" style="background-color: {{ $navSpace->color_code }}"></span>
                            <span class="text-sm font-medium vault-text truncate">{{ $navSpace->name }}</span>
                        </div>
                        <span class="text-xs vault-text-muted">&rarr;</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- More / Settings Bottom Sheet --}}
    <div
        x-show="moreSheet"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-end bg-black/60 backdrop-blur-xs"
    >
        <div
            @click.outside="moreSheet = false"
            style="padding-bottom: calc(1.25rem + env(safe-area-inset-bottom));"
            class="w-full vault-surface border-t vault-border rounded-t-2xl p-5 space-y-4"
        >
            <div class="w-10 h-1 rounded-full bg-zinc-600/50 mx-auto"></div>
            <div class="pb-3 border-b vault-border">
                <div class="text-sm font-semibold vault-text">{{ auth()->user()?->name }}</div>
                <div class="text-xs vault-text-muted">{{ auth()->user()?->email }}</div>
            </div>

            <div class="space-y-2.5">
                <a
                    href="{{ route('account.password.edit') }}"
                    class="w-full flex items-center justify-between px-4 min-h-[48px] rounded-xl vault-btn text-sm font-medium"
                >
                    <span>Change Password</span>
                    <span class="text-xs vault-text-secondary">&rarr;</span>
                </a>

                <button
                    @click="$store.theme.toggle()"
                    type="button"
                    class="w-full flex items-center justify-between px-4 min-h-[48px] rounded-xl vault-btn text-sm font-medium cursor-pointer"
                >
                    <span>Appearance</span>
                    <span class="text-xs vault-text-secondary" x-text="$store.theme.mode === 'dark' ? 'Soft Dark' : 'Soft Light'"></span>
                </button>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-full flex items-center justify-center px-4 min-h-[48px] rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-sm font-semibold cursor-pointer"
                    >
                        Sign Out
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
