@extends('layouts.guest')

@section('title', 'Sign In — Vault Manage')

@section('content')
<div class="w-full max-w-md vault-surface border vault-border rounded-2xl p-6 sm:p-8 shadow-xl">
    <div class="flex items-center gap-3 mb-6">
        <div class="h-10 w-10 rounded-xl vault-inner border vault-border flex items-center justify-center text-indigo-400">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
        </div>
        <div>
            <h1 class="text-lg font-semibold vault-text tracking-tight">Vault Manage</h1>
            <p class="text-xs vault-text-secondary">Private multi-space workspace</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-5 p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-xs text-rose-300 space-y-1">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-xs font-medium vault-text-secondary mb-1.5">Email Address</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                class="w-full px-3.5 py-2.5 rounded-xl vault-input text-sm transition"
                placeholder="admin@vault.local"
            >
        </div>

        <div>
            <label for="password" class="block text-xs font-medium vault-text-secondary mb-1.5">Password</label>
            <input
                id="password"
                type="password"
                name="password"
                required
                class="w-full px-3.5 py-2.5 rounded-xl vault-input text-sm transition"
                placeholder="••••••••••••"
            >
        </div>

        <label class="flex items-center gap-2 text-xs vault-text-secondary cursor-pointer select-none">
            <input type="checkbox" name="remember" value="1" class="rounded vault-input text-indigo-500 focus:ring-0">
            Keep me signed in on this device
        </label>

        <button
            type="submit"
            class="w-full py-2.5 px-4 rounded-xl vault-btn font-semibold text-sm cursor-pointer"
        >
            Unlock Vault
        </button>
    </form>
</div>
@endsection
