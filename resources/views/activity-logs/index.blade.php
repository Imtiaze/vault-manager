@extends('layouts.app')

@section('title', 'Activity Logs — Vault Manage')
@section('page_title', 'Activity Logs')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold vault-text">Activity Logs</h1>
            <p class="text-xs vault-text-secondary mt-0.5">Immutable audit trail for secret reveals, copies, uploads, and record changes.</p>
        </div>

        <form method="GET" action="{{ route('activity-logs.index') }}" class="flex flex-wrap items-center gap-2">
            <div class="w-40">
                <x-select
                    name="space_id"
                    placeholder="All Spaces"
                    :value="request('space_id', '')"
                    :options="$spaces->pluck('name', 'id')->all()"
                />
            </div>

            <div class="w-44">
                <x-select
                    name="action"
                    placeholder="All Actions"
                    :value="request('action', '')"
                    :options="collect($actions)->mapWithKeys(fn ($act) => [$act->value => $act->value])->all()"
                />
            </div>

            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-medium vault-btn cursor-pointer min-h-[40px]">Filter</button>
        </form>
    </div>

    {{-- Mobile Stacked Cards (< md) --}}
    <div class="md:hidden space-y-3">
        @forelse ($logs as $log)
            @php
                $badgeClass = match ($log->action->value) {
                    'viewed_credential', 'viewed_nid' => 'bg-amber-500/10 text-amber-300 border-amber-500/30',
                    'copied' => 'bg-cyan-500/10 text-cyan-300 border-cyan-500/30',
                    'created' => 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30',
                    'deleted' => 'bg-rose-500/10 text-rose-300 border-rose-500/30',
                    default => 'vault-inner vault-text-secondary vault-border',
                };
            @endphp
            <div class="vault-surface border vault-border rounded-xl p-4 space-y-2.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="px-2 py-0.5 rounded border font-mono text-[11px] {{ $badgeClass }}">
                        {{ $log->action->value }}
                    </span>
                    <span class="vault-text-muted">{{ $log->created_at?->diffForHumans() }}</span>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        @if ($log->space)
                            <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $log->space->color_code }}"></span>
                            <span class="font-medium vault-text truncate">{{ $log->space->name }}</span>
                        @else
                            <span class="vault-text-muted">System</span>
                        @endif
                    </div>
                    <span class="font-mono vault-text-secondary truncate">
                        {{ $log->subject_type ? class_basename($log->subject_type) . ' #' . $log->subject_id : '—' }}
                    </span>
                </div>

                <div class="pt-2 border-t vault-border flex items-center justify-between vault-text-muted text-[11px]">
                    <span>{{ $log->user?->name ?? 'System' }}</span>
                    <span class="font-mono">{{ $log->ip_address ?? '—' }}</span>
                </div>
            </div>
        @empty
            <div class="vault-surface border vault-border rounded-xl p-6 text-center text-xs vault-text-muted">
                No activity logs found.
            </div>
        @endforelse
    </div>

    {{-- Desktop Table (md+) --}}
    <div class="hidden md:block vault-surface border vault-border rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="vault-inner border-b vault-border vault-text-muted uppercase tracking-wider text-[10px]">
                    <tr>
                        <th class="px-4 py-3">Action</th>
                        <th class="px-4 py-3">Space</th>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Subject</th>
                        <th class="px-4 py-3">IP Address</th>
                        <th class="px-4 py-3">Timestamp</th>
                    </tr>
                </thead>
                <tbody class="vault-divide">
                    @forelse ($logs as $log)
                        @php
                            $badgeClass = match ($log->action->value) {
                                'viewed_credential', 'viewed_nid' => 'bg-amber-500/10 text-amber-300 border-amber-500/30',
                                'copied' => 'bg-cyan-500/10 text-cyan-300 border-cyan-500/30',
                                'created' => 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30',
                                'deleted' => 'bg-rose-500/10 text-rose-300 border-rose-500/30',
                                default => 'vault-inner vault-text-secondary vault-border',
                            };
                        @endphp
                        <tr class="hover:bg-white/5 transition">
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded border font-mono text-[11px] {{ $badgeClass }}">
                                    {{ $log->action->value }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if ($log->space)
                                    <span class="inline-flex items-center gap-1.5 vault-text">
                                        <span class="w-2 h-2 rounded-full opacity-85" style="background-color: {{ $log->space->color_code }}"></span>
                                        {{ $log->space->name }}
                                    </span>
                                @else
                                    <span class="vault-text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 vault-text">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="px-4 py-3 font-mono vault-text-secondary">
                                {{ $log->subject_type ? class_basename($log->subject_type) . ' #' . $log->subject_id : '—' }}
                            </td>
                            <td class="px-4 py-3 font-mono vault-text-secondary">{{ $log->ip_address ?? '—' }}</td>
                            <td class="px-4 py-3 vault-text-secondary">
                                <div>{{ $log->created_at?->diffForHumans() }}</div>
                                <div class="text-[11px] vault-text-muted">{{ $log->created_at?->format('M j, Y · g:i A') }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center vault-text-muted">No activity logs found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($logs->hasPages())
        <div class="vault-surface border vault-border rounded-xl px-4 py-3">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection
