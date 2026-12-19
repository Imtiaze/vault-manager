<div
    style="--space-color: {{ $space->color_code }}"
    class="mb-6 vault-surface border vault-border rounded-xl space-accent-top overflow-hidden"
>
    <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0">
            <div class="flex items-center gap-3">
                <span class="w-3 h-3 rounded-full shrink-0 opacity-85" style="background-color: {{ $space->color_code }}"></span>
                <h1 class="text-xl sm:text-2xl font-semibold tracking-tight vault-text truncate">{{ $space->name }}</h1>
                @unless ($space->is_active)
                    <span class="px-2 py-0.5 text-xs rounded-full vault-inner vault-text-secondary border vault-border">Archived</span>
                @endunless
            </div>
            @if ($space->description)
                <p class="mt-1.5 text-sm vault-text-secondary">{{ $space->description }}</p>
            @endif
        </div>

        <div class="flex items-center gap-2 shrink-0">
            @yield('space_actions')
        </div>
    </div>

    <div class="px-5 sm:px-6 border-t vault-border flex items-center gap-6 overflow-x-auto no-scrollbar text-sm">
        <a
            href="{{ route('spaces.show', $space) }}"
            class="min-h-[44px] flex items-center font-medium whitespace-nowrap transition {{ request()->routeIs('spaces.show') ? 'space-tab-active' : 'vault-text-secondary hover:vault-text' }}"
        >
            Overview
        </a>
        @if ($space->hasModule('entries'))
            <a
                href="{{ route('spaces.entries.index', $space) }}"
                class="min-h-[44px] flex items-center font-medium whitespace-nowrap transition {{ request()->routeIs('spaces.entries.*') ? 'space-tab-active' : 'vault-text-secondary hover:vault-text' }}"
            >
                Entries
            </a>
        @endif
        @if ($space->hasModule('credentials'))
            <a
                href="{{ route('spaces.credentials.index', $space) }}"
                class="min-h-[44px] flex items-center font-medium whitespace-nowrap transition {{ request()->routeIs('spaces.credentials.*') ? 'space-tab-active' : 'vault-text-secondary hover:vault-text' }}"
            >
                Credentials
            </a>
        @endif
        @if ($space->hasModule('bank_accounts'))
            <a
                href="{{ route('spaces.bank-accounts.index', $space) }}"
                class="min-h-[44px] flex items-center font-medium whitespace-nowrap transition {{ request()->routeIs('spaces.bank-accounts.*') ? 'space-tab-active' : 'vault-text-secondary hover:vault-text' }}"
            >
                Bank Accounts
            </a>
        @endif
        @if ($space->hasModule('partners'))
            <a
                href="{{ route('spaces.partners.index', $space) }}"
                class="min-h-[44px] flex items-center font-medium whitespace-nowrap transition {{ request()->routeIs('spaces.partners.*') ? 'space-tab-active' : 'vault-text-secondary hover:vault-text' }}"
            >
                Partners
            </a>
        @endif
    </div>
</div>
