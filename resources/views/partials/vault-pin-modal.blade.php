{{-- Global 4-Digit Vault PIN Prompt Modal --}}
<div
    x-data
    x-show="$store.vaultPin.open"
    x-cloak
    @keydown.escape.window="$store.vaultPin.cancel()"
    class="fixed inset-0 z-[80] flex items-end md:items-center justify-center p-0 md:p-4 bg-black/65 backdrop-blur-xs"
>
    <div
        @click.outside="$store.vaultPin.cancel()"
        class="vault-surface border vault-border rounded-t-2xl md:rounded-2xl w-full md:max-w-xs p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] md:pb-5 shadow-2xl space-y-4"
    >
        <div class="w-10 h-1 rounded-full bg-zinc-600/50 mx-auto md:hidden"></div>
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg vault-inner border vault-border flex items-center justify-center text-indigo-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </span>
                <h3 class="text-sm font-semibold vault-text">Enter Vault PIN</h3>
            </div>
            <button type="button" @click="$store.vaultPin.cancel()" class="vault-text-secondary hover:vault-text cursor-pointer p-1">&times;</button>
        </div>

        <p class="text-xs vault-text-secondary">Enter your 4-digit PIN to unmask this secret.</p>

        <template x-if="$store.vaultPin.error">
            <div class="px-3 py-2 rounded-lg bg-rose-500/15 border border-rose-500/30 text-[11px] text-rose-300" x-text="$store.vaultPin.error"></div>
        </template>

        <form @submit.prevent="$store.vaultPin.submit()" class="space-y-4">
            <input
                x-ref="vaultPinInput"
                x-effect="if ($store.vaultPin.open) { $nextTick(() => $refs.vaultPinInput?.focus()); }"
                type="password"
                inputmode="numeric"
                maxlength="4"
                pattern="[0-9]{4}"
                autocomplete="one-time-code"
                x-model="$store.vaultPin.pin"
                @input="$store.vaultPin.pin = $store.vaultPin.pin.replace(/\D/g, '').slice(0, 4); if ($store.vaultPin.pin.length === 4) { $store.vaultPin.submit(); }"
                placeholder="••••"
                class="w-full px-4 py-2.5 rounded-xl vault-input text-center text-lg font-mono tracking-[0.6em]"
                required
            >

            <div class="flex items-center justify-end gap-2">
                <button type="button" @click="$store.vaultPin.cancel()" class="px-3.5 py-2 rounded-xl text-xs font-medium vault-text-secondary hover:vault-text cursor-pointer">Cancel</button>
                <button type="submit" :disabled="$store.vaultPin.pin.length !== 4" class="px-4 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer disabled:opacity-40">Unlock</button>
            </div>
        </form>
    </div>
</div>
