<div
    style="--space-color: {{ $space->color_code }}"
    class="mb-4 vault-surface border vault-border rounded-xl space-accent-top overflow-hidden"
>
    <div class="px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="min-w-0 flex flex-col sm:flex-row sm:items-baseline sm:gap-2.5">
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-2.5 h-2.5 rounded-full shrink-0 opacity-85" style="background-color: {{ $space->color_code }}"></span>
                <h1 class="text-base sm:text-lg font-semibold tracking-tight vault-text truncate">{{ $space->name }}</h1>
                @unless ($space->is_active)
                    <span class="px-1.5 py-0.5 text-[10px] rounded-full vault-inner vault-text-secondary border vault-border">Archived</span>
                @endunless
            </div>
            @if ($space->description)
                <p class="text-xs vault-text-secondary truncate">{{ $space->description }}</p>
            @endif
        </div>

        <div class="flex items-center gap-2 shrink-0">
            @yield('space_actions')
        </div>
    </div>

    <div class="px-4 border-t vault-border flex items-center gap-5 overflow-x-auto no-scrollbar text-xs">
        <a
            href="{{ route('spaces.show', $space) }}"
            class="min-h-[38px] flex items-center font-medium whitespace-nowrap transition {{ request()->routeIs('spaces.show') ? 'space-tab-active' : 'vault-text-secondary hover:vault-text' }}"
        >
            Overview
        </a>
        @if ($space->hasModule('entries'))
            <a
                href="{{ route('spaces.entries.index', $space) }}"
                class="min-h-[38px] flex items-center font-medium whitespace-nowrap transition {{ request()->routeIs('spaces.entries.*') ? 'space-tab-active' : 'vault-text-secondary hover:vault-text' }}"
            >
                Entries
            </a>
        @endif
        @if ($space->hasModule('bank_accounts'))
            <a
                href="{{ route('spaces.bank-accounts.index', $space) }}"
                class="min-h-[38px] flex items-center font-medium whitespace-nowrap transition {{ request()->routeIs('spaces.bank-accounts.*') ? 'space-tab-active' : 'vault-text-secondary hover:vault-text' }}"
            >
                Bank Accounts
            </a>
        @endif
    </div>
</div>
