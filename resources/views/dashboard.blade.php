@extends('layouts.app')

@section('title', 'Dashboard — Vault Manage')
@section('page_title', 'Dashboard')

@section('topbar_actions')
    <a
        href="{{ route('spaces.index') }}"
        class="inline-flex items-center h-10 md:h-9 px-3 rounded-lg text-xs font-medium vault-btn"
    >
        + Manage Spaces
    </a>
@endsection

@section('content')
<div class="space-y-8">
    {{-- Pinned Quick Access --}}
    @if ($pinnedEntries->isNotEmpty() || $pinnedBankAccounts->isNotEmpty())
        <section class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold vault-text">Pinned Quick Access</h2>
                <span class="text-[11px] vault-text-muted">Click any field to copy</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                @foreach ($pinnedBankAccounts as $acc)
                    <div style="--space-color: {{ $acc->space?->color_code ?? '#6366F1' }}" class="vault-surface border vault-border rounded-xl p-4 space-accent-top flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $acc->space?->color_code ?? '#6366F1' }}"></span>
                                <a href="{{ route('spaces.bank-accounts.index', $acc->space) }}" class="text-xs font-semibold vault-text hover:underline truncate">{{ $acc->institution_name }}</a>
                                <span class="text-[10px] vault-text-muted">{{ $acc->space?->name }}</span>
                            </div>
                            <div class="mt-1 text-sm font-mono font-semibold vault-text truncate">{{ $acc->account_number }}</div>
                        </div>
                        <button type="button" onclick="window.vaultCopy(@js($acc->account_number), @js($acc->institution_name . ' Account'))" class="px-2.5 py-1 rounded-lg vault-btn text-xs cursor-pointer shrink-0">Copy</button>
                    </div>
                @endforeach

                @foreach ($pinnedEntries as $pEntry)
                    @php
                        $pMeta = collect($pEntry->metadata ?? [])->except(['progress', 'syllabus']);
                    @endphp
                    <div style="--space-color: {{ $pEntry->space?->color_code ?? '#6366F1' }}" class="vault-surface border vault-border rounded-xl p-4 space-accent-top space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $pEntry->space?->color_code ?? '#6366F1' }}"></span>
                                <a href="{{ route('spaces.entries.show', [$pEntry->space, $pEntry]) }}" class="text-xs font-semibold vault-text hover:underline truncate">{{ $pEntry->title }}</a>
                            </div>
                            <span class="text-[10px] vault-text-muted shrink-0">{{ $pEntry->space?->name }}</span>
                        </div>
                        @if ($pEntry->url)
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <a href="{{ $pEntry->url }}" target="_blank" rel="noopener noreferrer" class="text-indigo-400 hover:underline truncate">{{ $pEntry->url }} &#8599;</a>
                                <button type="button" onclick="window.vaultCopy(@js($pEntry->url), 'URL')" class="vault-text-muted hover:vault-text cursor-pointer shrink-0">Copy</button>
                            </div>
                        @endif
                        @if ($pMeta->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($pMeta as $mk => $mv)
                                    @php $mStr = is_array($mv) ? json_encode($mv) : (string) $mv; @endphp
                                    <button type="button" onclick="window.vaultCopy(@js($mStr), @js(str_replace('_', ' ', $mk)))" class="px-2 py-0.5 rounded vault-inner border vault-border text-[11px] cursor-pointer">
                                        <span class="vault-text-muted">{{ str_replace('_', ' ', $mk) }}:</span>
                                        <span class="vault-text font-medium">{{ $mStr }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Spaces Grid --}}
    <section>
        <div class="flex items-center justify-between mb-4">
            <div>
                <h1 class="text-xl font-semibold tracking-tight vault-text">Your Spaces</h1>
                <p class="text-xs vault-text-secondary mt-0.5">Select a color-coded workspace to manage entries, credentials, and partners.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach ($spaces as $item)
                <a
                    href="{{ route('spaces.show', $item) }}"
                    style="--space-color: {{ $item->color_code }}"
                    class="group vault-surface border vault-border hover:border-[#3B4252] rounded-xl p-5 space-accent-top transition flex flex-col justify-between gap-4 {{ $item->is_active ? '' : 'opacity-65' }}"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0 opacity-85" style="background-color: {{ $item->color_code }}"></span>
                                <h2 class="text-base font-semibold vault-text truncate">{{ $item->name }}</h2>
                            </div>
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-medium space-badge shrink-0">
                                {{ $item->is_active ? 'Active' : 'Archived' }}
                            </span>
                        </div>
                        @if ($item->description)
                            <p class="mt-2 text-xs vault-text-secondary line-clamp-2">{{ $item->description }}</p>
                        @endif
                    </div>

                    <div class="pt-3 border-t vault-border grid grid-cols-3 gap-2 text-center">
                        <div class="vault-inner rounded-lg py-2 px-1">
                            <div class="text-sm font-semibold vault-text">{{ $item->entries_count }}</div>
                            <div class="text-[10px] uppercase tracking-wider vault-text-muted">Entries</div>
                        </div>
                        <div class="vault-inner rounded-lg py-2 px-1">
                            <div class="text-sm font-semibold vault-text">{{ $item->credentials_count }}</div>
                            <div class="text-[10px] uppercase tracking-wider vault-text-muted">Secrets</div>
                        </div>
                        <div class="vault-inner rounded-lg py-2 px-1">
                            <div class="text-sm font-semibold vault-text">{{ $item->partners_count }}</div>
                            <div class="text-[10px] uppercase tracking-wider vault-text-muted">Partners</div>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Recent Activity --}}
    <section class="vault-surface border vault-border rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b vault-border flex items-center justify-between">
            <h2 class="text-sm font-semibold vault-text">Recent Activity</h2>
            <a href="{{ route('activity-logs.index') }}" class="text-xs vault-text-secondary hover:vault-text transition">View all &rarr;</a>
        </div>

        @if ($recentLogs->isEmpty())
            <div class="p-6 text-xs vault-text-muted">No activity recorded yet.</div>
        @else
            <div class="vault-divide">
                @foreach ($recentLogs as $log)
                    <div class="px-5 py-3 flex items-center justify-between gap-4 text-xs">
                        <div class="flex items-center gap-3 min-w-0">
                            @if ($log->space)
                                <span class="w-2 h-2 rounded-full shrink-0 opacity-85" style="background-color: {{ $log->space->color_code }}"></span>
                            @endif
                            <span class="font-medium vault-text">{{ $log->user?->name ?? 'System' }}</span>
                            <span class="px-2 py-0.5 rounded vault-inner vault-text-secondary border vault-border font-mono text-[11px]">
                                {{ $log->action->value }}
                            </span>
                            @if ($log->space)
                                <span class="vault-text-secondary truncate">in {{ $log->space->name }}</span>
                            @endif
                        </div>
                        <span class="vault-text-muted shrink-0">{{ $log->created_at?->diffForHumans() }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
