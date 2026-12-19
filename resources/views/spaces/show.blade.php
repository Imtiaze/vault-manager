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
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <a href="{{ route('spaces.entries.index', $space) }}" class="vault-surface border vault-border hover:border-[#3B4252] rounded-xl p-4 transition">
            <div class="text-xs vault-text-secondary">Dynamic Entries</div>
            <div class="mt-1 text-2xl font-semibold vault-text">{{ $space->entries_count }}</div>
        </a>
        <a href="{{ route('spaces.credentials.index', $space) }}" class="vault-surface border vault-border hover:border-[#3B4252] rounded-xl p-4 transition">
            <div class="text-xs vault-text-secondary">Encrypted Credentials</div>
            <div class="mt-1 text-2xl font-semibold vault-text">{{ $space->credentials_count }}</div>
        </a>
        <a href="{{ route('spaces.bank-accounts.index', $space) }}" class="vault-surface border vault-border hover:border-[#3B4252] rounded-xl p-4 transition">
            <div class="text-xs vault-text-secondary">Bank Accounts</div>
            <div class="mt-1 text-2xl font-semibold vault-text">{{ $space->bank_accounts_count }}</div>
        </a>
        <a href="{{ route('spaces.partners.index', $space) }}" class="vault-surface border vault-border hover:border-[#3B4252] rounded-xl p-4 transition">
            <div class="text-xs vault-text-secondary">Partners & Team</div>
            <div class="mt-1 text-2xl font-semibold vault-text">{{ $space->partners_count }}</div>
        </a>
        <div class="vault-surface border vault-border rounded-xl p-4">
            <div class="text-xs vault-text-secondary">Space Attachments</div>
            <div class="mt-1 text-2xl font-semibold vault-text">{{ $space->attachments_count }}</div>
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
