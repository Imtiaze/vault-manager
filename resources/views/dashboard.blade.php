@extends('layouts.app')

@section('title', 'Dashboard — Vault Manage')
@section('page_title', 'Dashboard')

@section('topbar_actions')
    <a
        href="{{ route('spaces.index') }}"
        class="px-3 py-1.5 rounded-lg text-xs font-medium bg-zinc-100 text-zinc-950 hover:bg-white transition"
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
                <h1 class="text-xl font-semibold tracking-tight text-white">Your Spaces</h1>
                <p class="text-xs text-zinc-400 mt-0.5">Select a color-coded workspace to manage entries, credentials, and partners.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach ($spaces as $item)
                <a
                    href="{{ route('spaces.show', $item) }}"
                    style="--space-color: {{ $item->color_code }}"
                    class="group bg-[#111114] border border-[#27272A] hover:border-zinc-600 rounded-xl p-5 space-accent-top transition flex flex-col justify-between gap-4 {{ $item->is_active ? '' : 'opacity-60' }}"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $item->color_code }}"></span>
                                <h2 class="text-base font-semibold text-zinc-100 group-hover:text-white truncate">{{ $item->name }}</h2>
                            </div>
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-medium space-badge shrink-0">
                                {{ $item->is_active ? 'Active' : 'Archived' }}
                            </span>
                        </div>
                        @if ($item->description)
                            <p class="mt-2 text-xs text-zinc-400 line-clamp-2">{{ $item->description }}</p>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-[#27272A] grid grid-cols-3 gap-2 text-center">
                        <div class="bg-[#09090B] rounded-lg py-2 px-1">
                            <div class="text-sm font-semibold text-zinc-100">{{ $item->entries_count }}</div>
                            <div class="text-[10px] uppercase tracking-wider text-zinc-500">Entries</div>
                        </div>
                        <div class="bg-[#09090B] rounded-lg py-2 px-1">
                            <div class="text-sm font-semibold text-zinc-100">{{ $item->credentials_count }}</div>
                            <div class="text-[10px] uppercase tracking-wider text-zinc-500">Secrets</div>
                        </div>
                        <div class="bg-[#09090B] rounded-lg py-2 px-1">
                            <div class="text-sm font-semibold text-zinc-100">{{ $item->partners_count }}</div>
                            <div class="text-[10px] uppercase tracking-wider text-zinc-500">Partners</div>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Recent Activity --}}
    <section class="bg-[#111114] border border-[#27272A] rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-[#27272A] flex items-center justify-between">
            <h2 class="text-sm font-semibold text-zinc-200">Recent Activity</h2>
            <a href="{{ route('activity-logs.index') }}" class="text-xs text-zinc-400 hover:text-white transition">View all &rarr;</a>
        </div>

        @if ($recentLogs->isEmpty())
            <div class="p-6 text-xs text-zinc-500">No activity recorded yet.</div>
        @else
            <div class="divide-y divide-[#27272A]">
                @foreach ($recentLogs as $log)
                    <div class="px-5 py-3 flex items-center justify-between gap-4 text-xs">
                        <div class="flex items-center gap-3 min-w-0">
                            @if ($log->space)
                                <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $log->space->color_code }}"></span>
                            @endif
                            <span class="font-medium text-zinc-200">{{ $log->user?->name ?? 'System' }}</span>
                            <span class="px-2 py-0.5 rounded bg-zinc-800 text-zinc-300 border border-zinc-700 font-mono text-[11px]">
                                {{ $log->action->value }}
                            </span>
                            @if ($log->space)
                                <span class="text-zinc-400 truncate">in {{ $log->space->name }}</span>
                            @endif
                        </div>
                        <span class="text-zinc-500 shrink-0">{{ $log->created_at?->diffForHumans() }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
