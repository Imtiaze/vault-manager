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
            <div class="divide-y vault-border">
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
