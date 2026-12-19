<div
    style="--space-color: {{ $space->color_code }}"
    class="mb-6 bg-[#111114] border border-[#27272A] rounded-xl space-accent-top overflow-hidden"
>
    <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0">
            <div class="flex items-center gap-3">
                <span class="w-3 h-3 rounded-full shrink-0" style="background-color: {{ $space->color_code }}"></span>
                <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-white truncate">{{ $space->name }}</h1>
                @unless ($space->is_active)
                    <span class="px-2 py-0.5 text-xs rounded-full bg-zinc-800 text-zinc-400 border border-zinc-700">Archived</span>
                @endunless
            </div>
            @if ($space->description)
                <p class="mt-1.5 text-sm text-zinc-400">{{ $space->description }}</p>
            @endif
        </div>

        <div class="flex items-center gap-2 shrink-0">
            @yield('space_actions')
        </div>
    </div>

    <div class="px-5 sm:px-6 border-t border-[#27272A] flex items-center gap-6 overflow-x-auto text-sm">
        <a
            href="{{ route('spaces.show', $space) }}"
            class="py-3 font-medium whitespace-nowrap transition {{ request()->routeIs('spaces.show') ? 'space-tab-active' : 'text-zinc-400 hover:text-zinc-200' }}"
        >
            Overview
        </a>
        <a
            href="{{ route('spaces.entries.index', $space) }}"
            class="py-3 font-medium whitespace-nowrap transition {{ request()->routeIs('spaces.entries.*') ? 'space-tab-active' : 'text-zinc-400 hover:text-zinc-200' }}"
        >
            Entries
        </a>
        <a
            href="{{ route('spaces.credentials.index', $space) }}"
            class="py-3 font-medium whitespace-nowrap transition {{ request()->routeIs('spaces.credentials.*') ? 'space-tab-active' : 'text-zinc-400 hover:text-zinc-200' }}"
        >
            Credentials
        </a>
        <a
            href="{{ route('spaces.partners.index', $space) }}"
            class="py-3 font-medium whitespace-nowrap transition {{ request()->routeIs('spaces.partners.*') ? 'space-tab-active' : 'text-zinc-400 hover:text-zinc-200' }}"
        >
            Partners
        </a>
    </div>
</div>
