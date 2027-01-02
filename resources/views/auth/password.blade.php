@extends('layouts.app')

@section('title', 'Profile & Security — Vault Manage')
@section('page_title', 'Profile & Security')

@section('content')
@php
    $user = auth()->user();
    $hasPin = $user?->hasVaultPin() ?? false;
    $pinTimeout = (string) ($user?->vault_pin_timeout ?? 0);
@endphp
<div class="max-w-lg mx-auto space-y-6">
    <div>
        <h1 class="text-xl font-semibold vault-text">Profile &amp; Security</h1>
        <p class="text-xs vault-text-secondary mt-0.5">Manage your 4-digit secret reveal PIN and vault master password.</p>
    </div>

    @if ($errors->any())
        <div class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-xs text-rose-300 space-y-1">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    {{-- 4-Digit Vault Reveal PIN Settings --}}
    <div class="vault-surface border vault-border rounded-2xl p-6 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold vault-text">Vault Reveal PIN (4-Digit)</h2>
                <p class="text-xs vault-text-secondary mt-0.5">Require a 4-digit PIN whenever unmasking or copying secrets.</p>
            </div>
            <span class="px-2 py-0.5 rounded-md text-[11px] font-medium border {{ $hasPin ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-300' : 'vault-inner vault-border vault-text-muted' }}">
                {{ $hasPin ? 'Active' : 'Not Set' }}
            </span>
        </div>

        <form method="POST" action="{{ route('account.vault-pin.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="vault_pin" class="block text-xs font-medium vault-text-secondary mb-1.5">
                        {{ $hasPin ? 'New 4-Digit PIN (optional)' : '4-Digit PIN' }}
                    </label>
                    <x-password-input
                        id="vault_pin"
                        name="vault_pin"
                        inputmode="numeric"
                        maxlength="4"
                        pattern="[0-9]{4}"
                        placeholder="••••"
                        :required="!$hasPin"
                        autocomplete="off"
                    />
                </div>

                <div>
                    <label for="vault_pin_confirmation" class="block text-xs font-medium vault-text-secondary mb-1.5">Confirm 4-Digit PIN</label>
                    <x-password-input
                        id="vault_pin_confirmation"
                        name="vault_pin_confirmation"
                        inputmode="numeric"
                        maxlength="4"
                        pattern="[0-9]{4}"
                        placeholder="••••"
                        :required="!$hasPin"
                        autocomplete="off"
                    />
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium vault-text-secondary mb-1.5">PIN Prompt Frequency</label>
                <x-select
                    name="vault_pin_timeout"
                    :value="$pinTimeout"
                    placeholder=""
                    :options="[
                        '0' => 'Ask Every Time (Default)',
                        '1' => 'Keep Unlocked for 1 Minute',
                        '5' => 'Keep Unlocked for 5 Minutes',
                        '15' => 'Keep Unlocked for 15 Minutes',
                        '30' => 'Keep Unlocked for 30 Minutes',
                    ]"
                />
            </div>

            <div>
                <label for="pin_current_password" class="block text-xs font-medium vault-text-secondary mb-1.5">Current Account Password</label>
                <x-password-input
                    id="pin_current_password"
                    name="current_password"
                    required
                    autocomplete="current-password"
                />
            </div>

            <div class="pt-1 flex items-center justify-between gap-2">
                @if ($hasPin)
                    <button
                        type="submit"
                        form="remove-vault-pin-form"
                        @click="document.getElementById('remove-pin-password').value = document.getElementById('pin_current_password')?.value || ''"
                        class="px-3.5 py-2 rounded-xl text-xs font-medium text-rose-400 hover:bg-rose-500/10 transition cursor-pointer"
                    >
                        Remove PIN
                    </button>
                @else
                    <span></span>
                @endif
                <button
                    type="submit"
                    class="px-5 py-2.5 min-h-[44px] rounded-xl vault-btn text-sm font-semibold cursor-pointer"
                >
                    Save PIN Settings
                </button>
            </div>
        </form>

        @if ($hasPin)
            <form id="remove-vault-pin-form" method="POST" action="{{ route('account.vault-pin.destroy') }}" class="hidden">
                @csrf
                @method('DELETE')
                <input type="hidden" id="remove-pin-password" name="current_password" value="">
            </form>
        @endif
    </div>

    {{-- Change Master Password --}}
    <div class="vault-surface border vault-border rounded-2xl p-6 space-y-4">
        <div>
            <h2 class="text-sm font-semibold vault-text">Change Master Password</h2>
            <p class="text-xs vault-text-secondary mt-0.5">Use a strong, unique passphrase for your account login.</p>
        </div>

        <form method="POST" action="{{ route('account.password.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="block text-xs font-medium vault-text-secondary mb-1.5">Current Password</label>
                <x-password-input
                    id="current_password"
                    name="current_password"
                    required
                    autocomplete="current-password"
                />
            </div>

            <div>
                <label for="password" class="block text-xs font-medium vault-text-secondary mb-1.5">New Password</label>
                <x-password-input
                    id="password"
                    name="password"
                    required
                    autocomplete="new-password"
                />
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-medium vault-text-secondary mb-1.5">Confirm New Password</label>
                <x-password-input
                    id="password_confirmation"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                />
            </div>

            <div class="pt-2 flex justify-end">
                <button
                    type="submit"
                    class="px-5 py-2.5 min-h-[44px] rounded-xl vault-btn text-sm font-semibold cursor-pointer"
                >
                    Update Password
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
