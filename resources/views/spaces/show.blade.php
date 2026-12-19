@extends('layouts.app')

@section('title', $space->name . ' — Vault Manage')

@section('space_actions')
    <a href="{{ route('spaces.credentials.index', $space) }}" class="px-3 py-1.5 rounded-lg text-xs font-medium bg-zinc-800 text-zinc-200 hover:bg-zinc-700 transition">
        Credentials ({{ $space->credentials_count }})
    </a>
    <a href="{{ route('spaces.entries.index', $space) }}" class="px-3 py-1.5 rounded-lg text-xs font-medium bg-zinc-100 text-zinc-950 hover:bg-white transition">
        Entries ({{ $space->entries_count }})
    </a>
@endsection

@section('content')
@include('partials.space-header')

<div class="space-y-6">
    {{-- Quick Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('spaces.entries.index', $space) }}" class="bg-[#111114] border border-[#27272A] hover:border-zinc-600 rounded-xl p-4 transition">
            <div class="text-xs text-zinc-400">Dynamic Entries</div>
            <div class="mt-1 text-2xl font-semibold text-white">{{ $space->entries_count }}</div>
        </a>
        <a href="{{ route('spaces.credentials.index', $space) }}" class="bg-[#111114] border border-[#27272A] hover:border-zinc-600 rounded-xl p-4 transition">
            <div class="text-xs text-zinc-400">Encrypted Credentials</div>
            <div class="mt-1 text-2xl font-semibold text-white">{{ $space->credentials_count }}</div>
        </a>
        <a href="{{ route('spaces.partners.index', $space) }}" class="bg-[#111114] border border-[#27272A] hover:border-zinc-600 rounded-xl p-4 transition">
            <div class="text-xs text-zinc-400">Partners & Team</div>
            <div class="mt-1 text-2xl font-semibold text-white">{{ $space->partners_count }}</div>
        </a>
        <div class="bg-[#111114] border border-[#27272A] rounded-xl p-4">
            <div class="text-xs text-zinc-400">Space Attachments</div>
            <div class="mt-1 text-2xl font-semibold text-white">{{ $space->attachments_count }}</div>
        </div>
    </div>

    {{-- Space-level Attachments --}}
    @include('partials.attachments', [
        'attachableType' => 'space',
        'attachableId' => $space->id,
        'attachments' => $space->attachments,
        'title' => 'Space Documents & Files',
    ])
</div>
@endsection
