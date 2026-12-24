@props(['credential', 'space', 'entry' => null])

<div
    x-data="credentialCard('{{ route('credentials.reveal', $credential) }}', '{{ route('credentials.copy', $credential) }}')"
    style="--space-color: {{ $space->color_code }}"
    class="vault-surface border vault-border rounded-xl p-5 space-y-3"
>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
                <h4 class="text-sm font-semibold vault-text truncate">{{ $credential->label }}</h4>
                <span class="px-2 py-0.5 rounded-md text-[11px] font-medium space-badge">
                    {{ $credential->typeLabel($space) }}
                </span>
            </div>
        </div>

        <button
            @click="reveal()"
            :disabled="loading"
            type="button"
            class="px-3 py-1.5 rounded-lg text-xs font-medium border transition cursor-pointer shrink-0"
            :class="revealed ? 'bg-amber-500/10 border-amber-500/40 text-amber-300' : 'vault-btn'"
        >
            <span x-show="!loading && !revealed">Reveal</span>
            <span x-show="loading" x-cloak>Loading...</span>
            <span x-show="!loading && revealed" x-cloak x-text="`Hide (${countdown}s)`"></span>
        </button>
    </div>

    @if ($credential->host_or_url || $credential->database_name)
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
            @if ($credential->host_or_url)
                <div class="vault-inner border vault-border rounded-lg px-3 py-2 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-[10px] uppercase tracking-wider vault-text-muted">Host / URL</div>
                        <div class="vault-text font-mono truncate">{{ $credential->host_or_url }}</div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if (str_starts_with($credential->host_or_url, 'http://') || str_starts_with($credential->host_or_url, 'https://'))
                            <a href="{{ $credential->host_or_url }}" target="_blank" rel="noopener noreferrer" class="text-[11px] text-indigo-400 hover:underline">&#8599;</a>
                        @endif
                        <button @click="copy('host_or_url', 'Host/URL')" type="button" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer">Copy</button>
                    </div>
                </div>
            @endif
            @if ($credential->database_name)
                <div class="vault-inner border vault-border rounded-lg px-3 py-2 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-[10px] uppercase tracking-wider vault-text-muted">Database</div>
                        <div class="vault-text font-mono truncate">{{ $credential->database_name }}</div>
                    </div>
                    <button @click="copy('database_name', 'Database')" type="button" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer shrink-0">Copy</button>
                </div>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
        <div class="vault-inner border vault-border rounded-lg px-3 py-2 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] uppercase tracking-wider vault-text-muted">Username / Key</div>
                <div class="vault-text font-mono truncate" x-text="revealed ? (secrets.username || '—') : '••••••••'"></div>
            </div>
            <button @click="copy('username', 'Username')" type="button" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer shrink-0">Copy</button>
        </div>

        <div class="vault-inner border vault-border rounded-lg px-3 py-2 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-[10px] uppercase tracking-wider vault-text-muted">Password / Secret</div>
                <div class="vault-text font-mono truncate" x-text="revealed ? (secrets.password || '—') : '••••••••••••'"></div>
            </div>
            <button @click="copy('password', 'Password')" type="button" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer shrink-0">Copy</button>
        </div>
    </div>

    <template x-if="revealed && secrets.extra_data && Object.keys(secrets.extra_data).length > 0">
        <div class="vault-inner border vault-border rounded-lg p-3 text-xs space-y-1">
            <div class="flex items-center justify-between">
                <span class="text-[10px] uppercase tracking-wider vault-text-muted">Extra Encrypted Data</span>
                <button @click="copy('extra_data', 'Extra Data')" type="button" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer">Copy JSON</button>
            </div>
            <pre class="vault-text-secondary font-mono text-[11px] overflow-x-auto" x-text="JSON.stringify(secrets.extra_data, null, 2)"></pre>
        </div>
    </template>

    @if ($entry)
        <div class="pt-2 border-t vault-border flex justify-end">
            <form method="POST" action="{{ route('spaces.entries.detach-credential', [$space, $entry, $credential]) }}" onsubmit="return confirm('Unlink this credential from {{ addslashes($entry->title) }}?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-[11px] vault-text-muted hover:text-rose-400 transition cursor-pointer">
                    Unlink from entry
                </button>
            </form>
        </div>
    @endif
</div>
