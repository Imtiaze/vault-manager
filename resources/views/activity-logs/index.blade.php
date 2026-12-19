@extends('layouts.app')

@section('title', 'Activity Logs — Vault Manage')
@section('page_title', 'Activity Logs')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-white">Activity Logs</h1>
            <p class="text-xs text-zinc-400 mt-0.5">Immutable audit trail for secret reveals, copies, uploads, and record changes.</p>
        </div>

        <form method="GET" action="{{ route('activity-logs.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="space_id" class="bg-[#111114] border border-[#27272A] rounded-xl px-3 py-2 text-xs text-zinc-200">
                <option value="">All Spaces</option>
                @foreach ($spaces as $sp)
                    <option value="{{ $sp->id }}" @selected(request('space_id') == $sp->id)>{{ $sp->name }}</option>
                @endforeach
            </select>

            <select name="action" class="bg-[#111114] border border-[#27272A] rounded-xl px-3 py-2 text-xs text-zinc-200">
                <option value="">All Actions</option>
                @foreach ($actions as $act)
                    <option value="{{ $act->value }}" @selected(request('action') === $act->value)>{{ $act->value }}</option>
                @endforeach
            </select>

            <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-medium bg-zinc-100 text-zinc-950 hover:bg-white cursor-pointer">Filter</button>
        </form>
    </div>

    <div class="bg-[#111114] border border-[#27272A] rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#09090B] border-b border-[#27272A] text-zinc-400 uppercase tracking-wider text-[10px]">
                    <tr>
                        <th class="px-4 py-3">Action</th>
                        <th class="px-4 py-3">Space</th>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Subject</th>
                        <th class="px-4 py-3">IP Address</th>
                        <th class="px-4 py-3">Timestamp</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#27272A]">
                    @forelse ($logs as $log)
                        @php
                            $badgeClass = match ($log->action->value) {
                                'viewed_credential', 'viewed_nid' => 'bg-amber-950/70 text-amber-300 border-amber-800/60',
                                'copied' => 'bg-cyan-950/70 text-cyan-300 border-cyan-800/60',
                                'created' => 'bg-emerald-950/70 text-emerald-300 border-emerald-800/60',
                                'deleted' => 'bg-rose-950/70 text-rose-300 border-rose-800/60',
                                default => 'bg-zinc-800 text-zinc-300 border-zinc-700',
                            };
                        @endphp
                        <tr class="hover:bg-zinc-900/50 transition">
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded border font-mono text-[11px] {{ $badgeClass }}">
                                    {{ $log->action->value }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if ($log->space)
                                    <span class="inline-flex items-center gap-1.5 text-zinc-200">
                                        <span class="w-2 h-2 rounded-full" style="background-color: {{ $log->space->color_code }}"></span>
                                        {{ $log->space->name }}
                                    </span>
                                @else
                                    <span class="text-zinc-500">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-zinc-200">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="px-4 py-3 font-mono text-zinc-400">
                                {{ $log->subject_type ? class_basename($log->subject_type) . ' #' . $log->subject_id : '—' }}
                            </td>
                            <td class="px-4 py-3 font-mono text-zinc-400">{{ $log->ip_address ?? '—' }}</td>
                            <td class="px-4 py-3 text-zinc-400">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-zinc-500">No activity logs found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="px-4 py-3 border-t border-[#27272A]">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
