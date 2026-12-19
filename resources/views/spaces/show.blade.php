@extends('layouts.app')

@section('title', $space->name . ' — Vault Manage')

@section('space_actions')
    <a href="{{ route('spaces.credentials.index', $space) }}" class="px-3 py-1.5 rounded-lg text-xs font-medium vault-btn">
        Credentials ({{ $space->credentials_count }})
    </a>
    <a href="{{ route('spaces.entries.index', $space) }}" class="px-3 py-1.5 rounded-lg text-xs font-medium vault-btn">
        Entries ({{ $space->entries_count }})
    </a>
@endsection

@section('content')
@include('partials.space-header')

<div class="space-y-6">
    {{-- Quick Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @if ($space->hasModule('entries'))
            <a href="{{ route('spaces.entries.index', $space) }}" class="vault-surface border vault-border hover:border-[#3B4252] rounded-xl p-4 transition">
                <div class="text-xs vault-text-secondary">Entries</div>
                <div class="mt-1 text-2xl font-semibold vault-text">{{ $space->entries_count }}</div>
            </a>
        @endif
        @if ($space->hasModule('credentials'))
            <a href="{{ route('spaces.credentials.index', $space) }}" class="vault-surface border vault-border hover:border-[#3B4252] rounded-xl p-4 transition">
                <div class="text-xs vault-text-secondary">Credentials</div>
                <div class="mt-1 text-2xl font-semibold vault-text">{{ $space->credentials_count }}</div>
            </a>
        @endif
        @if ($space->hasModule('bank_accounts'))
            <a href="{{ route('spaces.bank-accounts.index', $space) }}" class="vault-surface border vault-border hover:border-[#3B4252] rounded-xl p-4 transition">
                <div class="text-xs vault-text-secondary">Bank Accounts</div>
                <div class="mt-1 text-2xl font-semibold vault-text">{{ $space->bank_accounts_count }}</div>
            </a>
        @endif
        @if ($space->hasModule('partners'))
            <a href="{{ route('spaces.partners.index', $space) }}" class="vault-surface border vault-border hover:border-[#3B4252] rounded-xl p-4 transition">
                <div class="text-xs vault-text-secondary">Partners &amp; Team</div>
                <div class="mt-1 text-2xl font-semibold vault-text">{{ $space->partners_count }}</div>
            </a>
        @endif
        <div class="vault-surface border vault-border rounded-xl p-4">
            <div class="text-xs vault-text-secondary">Space Attachments</div>
            <div class="mt-1 text-2xl font-semibold vault-text">{{ $space->attachments_count }}</div>
        </div>
    </div>

    {{-- Quick Reference: Entries & Metadata (Blink-of-an-eye + 1-click Copy) --}}
    @if ($space->hasModule('entries') && $space->entries->isNotEmpty())
        <section class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold vault-text">Quick Info &amp; Key Records</h2>
                <a href="{{ route('spaces.entries.index', $space) }}" class="text-xs vault-text-secondary hover:vault-text transition">Manage Entries &rarr;</a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($space->entries as $entry)
                    @php
                        $meta = collect($entry->metadata ?? [])->except(['progress', 'syllabus']);
                    @endphp
                    <div class="vault-surface border vault-border rounded-xl p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('spaces.entries.show', [$space, $entry]) }}" class="text-sm font-semibold vault-text hover:underline truncate block">
                                    {{ $entry->title }}
                                </a>
                                @if ($entry->url)
                                    <div class="flex items-center gap-2 mt-0.5">
                                        <a href="{{ $entry->url }}" target="_blank" rel="noopener noreferrer" class="text-xs text-indigo-400 hover:underline truncate">
                                            {{ $entry->url }} &#8599;
                                        </a>
                                        <button type="button" onclick="window.vaultCopy(@js($entry->url), 'URL')" class="text-[11px] vault-text-muted hover:vault-text cursor-pointer shrink-0">Copy</button>
                                    </div>
                                @endif
                            </div>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-medium vault-inner vault-text-secondary border vault-border shrink-0">
                                {{ $entry->typeLabel($space) }}
                            </span>
                        </div>

                        @if ($meta->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5 pt-1">
                                @foreach ($meta as $mKey => $mVal)
                                    @php
                                        $valStr = is_array($mVal) ? json_encode($mVal) : (string) $mVal;
                                    @endphp
                                    <button
                                        type="button"
                                        onclick="window.vaultCopy(@js($valStr), @js(str_replace('_', ' ', $mKey)))"
                                        title="Click to copy"
                                        class="px-2.5 py-1 rounded-lg vault-inner border vault-border hover:border-[#3B4252] text-xs transition cursor-pointer text-left"
                                    >
                                        <span class="vault-text-muted">{{ str_replace('_', ' ', $mKey) }}:</span>
                                        <span class="vault-text font-medium">{{ $valStr }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @elseif ($entry->notes)
                            <p class="text-xs vault-text-secondary line-clamp-2">{{ $entry->notes }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Quick Reference: Bank & Wallets --}}
    @if ($space->hasModule('bank_accounts') && $space->bankAccounts->isNotEmpty())
        <section class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold vault-text">Quick Bank &amp; Wallets</h2>
                <a href="{{ route('spaces.bank-accounts.index', $space) }}" class="text-xs vault-text-secondary hover:vault-text transition">Manage Accounts &rarr;</a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($space->bankAccounts as $acc)
                    <div class="vault-surface border vault-border rounded-xl p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-xs font-semibold vault-text truncate">{{ $acc->institution_name }}</div>
                            <div class="text-xs font-mono vault-text-secondary truncate mt-0.5">{{ $acc->account_number }}</div>
                            @if ($acc->branch_name)
                                <div class="text-[11px] vault-text-muted truncate">{{ $acc->branch_name }}</div>
                            @endif
                        </div>
                        <button
                            type="button"
                            onclick="window.vaultCopy(@js($acc->account_number), @js($acc->institution_name . ' Account'))"
                            class="px-2.5 py-1 rounded-lg vault-btn text-xs cursor-pointer shrink-0"
                        >
                            Copy
                        </button>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Space-level Attachments --}}
    @include('partials.attachments', [
        'attachableType' => 'space',
        'attachableId' => $space->id,
        'attachments' => $space->attachments,
        'title' => 'Space Documents & Files',
    ])
</div>
@endsection
