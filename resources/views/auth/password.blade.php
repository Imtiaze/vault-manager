@extends('layouts.app')

@section('title', 'Change Password — Vault Manage')
@section('page_title', 'Change Password')

@section('content')
<div class="max-w-lg mx-auto space-y-6">
    <div>
        <h1 class="text-xl font-semibold vault-text">Change Password</h1>
        <p class="text-xs vault-text-secondary mt-0.5">Update your vault master password. Use a strong, unique passphrase.</p>
    </div>

    <div class="vault-surface border vault-border rounded-2xl p-6">
        @if ($errors->any())
            <div class="mb-5 p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-xs text-rose-300 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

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
