@extends('layouts.app')

@section('title', $entry->title . ' — ' . $space->name)

@section('content')
@include('partials.space-header')

<div
    x-data="{
        credModalOpen: false,
        attachModalOpen: false,
        credForm: {
            label: '',
            credential_type: 'api',
            host_or_url: '',
            database_name: '',
            username: '',
            password: '',
            extraRows: []
        },
        addExtraRow() {
            this.credForm.extraRows.push({ key: '', value: '' });
        },
        removeExtraRow(i) {
            this.credForm.extraRows.splice(i, 1);
        }
    }"
    class="space-y-6"
>
    {{-- Back link --}}
    <div>
        <a href="{{ route('spaces.entries.index', $space) }}" class="inline-flex items-center gap-1.5 text-xs vault-text-secondary hover:vault-text transition">
            &larr; Back to {{ $space->name }} Entries
        </a>
    </div>

    {{-- Entry Details Card --}}
    @php
        $meta = $entry->metadata ?? [];
        $progress = isset($meta['progress']) ? (int) $meta['progress'] : null;
        $extraMeta = collect($meta)->except(['platform', 'category', 'syllabus', 'progress']);
    @endphp
    <div style="--space-color: {{ $space->color_code }}" class="vault-surface border vault-border rounded-xl p-5 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
            <div class="space-y-1.5 min-w-0">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h2 class="text-lg sm:text-xl font-semibold vault-text">{{ $entry->title }}</h2>
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium space-badge">
                        {{ $entry->typeLabel($space) }}
                    </span>
                    @if (!empty($meta['platform']))
                        <span class="px-2 py-0.5 rounded-md text-[11px] vault-inner vault-text-secondary border vault-border">
                            {{ $meta['platform'] }}
                        </span>
                    @endif
                </div>

                @if ($entry->url)
                    <div class="flex items-center gap-2 flex-wrap">
                        <a href="{{ $entry->url }}" target="_blank" rel="noopener noreferrer" class="text-xs text-indigo-400 hover:underline break-all">
                            {{ $entry->url }} &#8599;
                        </a>
                        <button
                            type="button"
                            onclick="window.vaultCopy(@js($entry->url), 'URL')"
                            class="text-[11px] vault-text-muted hover:vault-text cursor-pointer shrink-0"
                        >
                            Copy
                        </button>
                    </div>
                @endif

                @if ($entry->notes)
                    <p class="text-xs vault-text-secondary pt-1 whitespace-pre-line">{{ $entry->notes }}</p>
                @endif
            </div>
        </div>

        @if ($entry->type === 'course' && $progress !== null)
            <div class="vault-inner border vault-border rounded-lg p-3 space-y-1.5">
                <div class="flex items-center justify-between text-xs">
                    <span class="vault-text-secondary">Course Progress</span>
                    <span class="font-semibold vault-text">{{ $progress }}%</span>
                </div>
                <div class="w-full h-2 rounded-full vault-surface overflow-hidden">
                    <div class="h-full rounded-full transition-all opacity-80" style="width: {{ min(100, max(0, $progress)) }}%; background-color: {{ $space->color_code }}"></div>
                </div>
                @if (!empty($meta['syllabus']))
                    <p class="text-[11px] vault-text-secondary pt-1">Syllabus: {{ $meta['syllabus'] }}</p>
                @endif
            </div>
        @endif

        @if ($extraMeta->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                @foreach ($extraMeta as $mKey => $mVal)
                    @php
                        $valStr = is_array($mVal) ? json_encode($mVal) : (string) $mVal;
                    @endphp
                    <div class="px-3 py-2 rounded-lg vault-inner border vault-border text-xs flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[10px] uppercase tracking-wider vault-text-muted">{{ str_replace('_', ' ', $mKey) }}</div>
                            <div class="vault-text font-medium break-words mt-0.5">{{ $valStr }}</div>
                        </div>
                        <button
                            type="button"
                            onclick="window.vaultCopy(@js($valStr), @js(str_replace('_', ' ', $mKey)))"
                            class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer shrink-0 pt-0.5"
                        >
                            Copy
                        </button>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Connected Credentials & APIs --}}
    <section class="space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold vault-text">Connected Credentials &amp; APIs ({{ $entry->credentials->count() }})</h3>
                <p class="text-xs vault-text-muted">All logins, databases, hosting panels, and API keys linked to this {{ strtolower($entry->typeLabel($space)) }}.</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                @if ($linkableCredentials->isNotEmpty())
                    <button
                        @click="attachModalOpen = true"
                        type="button"
                        class="px-3.5 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer shrink-0 min-h-[40px]"
                    >
                        Attach Existing
                    </button>
                @endif
                <button
                    @click="credModalOpen = true"
                    type="button"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer shrink-0 min-h-[40px]"
                >
                    + New Credential
                </button>
            </div>
        </div>

        @if ($entry->credentials->isEmpty())
            <div class="vault-surface border vault-border rounded-xl p-6 text-center text-xs vault-text-muted">
                No credentials or APIs linked to this {{ strtolower($entry->typeLabel($space)) }} yet.
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @foreach ($entry->credentials as $credential)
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
                                    <div class="text-[10px] uppercase tracking-wider vault-text-muted">Username</div>
                                    <div class="vault-text font-mono truncate" x-text="revealed ? (secrets.username || '—') : '••••••••'"></div>
                                </div>
                                <button @click="copy('username', 'Username')" type="button" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer shrink-0">Copy</button>
                            </div>

                            <div class="vault-inner border vault-border rounded-lg px-3 py-2 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-[10px] uppercase tracking-wider vault-text-muted">Password</div>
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

                        <div class="pt-2 border-t vault-border flex justify-end">
                            <form method="POST" action="{{ route('spaces.entries.detach-credential', [$space, $entry, $credential]) }}" onsubmit="return confirm('Unlink this credential from {{ addslashes($entry->title) }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-[11px] vault-text-muted hover:text-rose-400 transition cursor-pointer">
                                    Unlink from entry
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Attachments (collapsed/optional for Link entries with no files) --}}
    @if ($entry->type !== 'link' || $entry->attachments->isNotEmpty())
        @include('partials.attachments', [
            'attachableType' => 'entry',
            'attachableId' => $entry->id,
            'attachments' => $entry->attachments,
            'title' => 'Project Files & Documents',
        ])
    @else
        <div x-data="{ showUpload: false }" class="space-y-3">
            <button
                type="button"
                @click="showUpload = !showUpload"
                class="text-xs vault-text-muted hover:vault-text transition cursor-pointer"
                x-text="showUpload ? 'Hide attachments' : '+ Attach a file to this link (optional)'"
            ></button>
            <div x-show="showUpload" x-cloak>
                @include('partials.attachments', [
                    'attachableType' => 'entry',
                    'attachableId' => $entry->id,
                    'attachments' => $entry->attachments,
                    'title' => 'Link Files',
                ])
            </div>
        </div>
    @endif

    {{-- Attach Existing Credential Modal --}}
    <div x-show="attachModalOpen" x-cloak class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-4 bg-black/60 backdrop-blur-xs">
        <div
            @click.outside="attachModalOpen = false"
            style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom));"
            class="w-full max-w-md vault-surface border vault-border rounded-t-2xl md:rounded-2xl p-6 md:pb-6 space-y-4"
        >
            <div class="w-10 h-1 rounded-full bg-zinc-600/50 mx-auto md:hidden"></div>
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold vault-text">Attach Existing Credential</h2>
                <button @click="attachModalOpen = false" class="vault-text-secondary hover:vault-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center -mr-2">&times;</button>
            </div>

            <form action="{{ route('spaces.entries.attach-credential', [$space, $entry]) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1.5">Select Credential from {{ $space->name }}</label>
                    <x-select
                        name="credential_id"
                        placeholder="Choose a credential..."
                        :options="$linkableCredentials->mapWithKeys(fn ($c) => [$c->id => $c->label . ' (' . $c->typeLabel($space) . ')'])->all()"
                    />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="attachModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-medium vault-text-secondary hover:vault-text cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer">Attach Credential</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Quick Add Credential Modal (pre-linked to this Entry) --}}
    <div x-show="credModalOpen" x-cloak class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-4 bg-black/60 backdrop-blur-xs">
        <div
            @click.outside="credModalOpen = false"
            style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom));"
            class="w-full max-w-lg vault-surface border vault-border rounded-t-2xl md:rounded-2xl p-6 md:pb-6 space-y-4 max-h-[90dvh] overflow-y-auto"
        >
            <div class="w-10 h-1 rounded-full bg-zinc-600/50 mx-auto md:hidden"></div>
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold vault-text">Link Credential to {{ $entry->title }}</h2>
                <button @click="credModalOpen = false" class="vault-text-secondary hover:vault-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center -mr-2">&times;</button>
            </div>

            <form action="{{ route('spaces.credentials.store', $space) }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="entry_id" value="{{ $entry->id }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Label</label>
                        <input type="text" name="label" x-model="credForm.label" required placeholder="e.g. Payment Gateway API" class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Type</label>
                        <x-select
                            name="credential_type"
                            x-model="credForm.credential_type"
                            placeholder=""
                            :options="$space->allCredentialTypeOptions()"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4" :class="credForm.credential_type === 'database' ? 'sm:grid-cols-2' : ''">
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Host or URL</label>
                        <input type="text" name="host_or_url" x-model="credForm.host_or_url" placeholder="https://..." class="w-full px-3 py-2 rounded-xl vault-input text-sm font-mono">
                    </div>
                    <div x-show="credForm.credential_type === 'database'" x-cloak>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Database Name</label>
                        <input type="text" name="database_name" x-model="credForm.database_name" class="w-full px-3 py-2 rounded-xl vault-input text-sm font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Username</label>
                        <input type="text" name="username" x-model="credForm.username" class="w-full px-3 py-2 rounded-xl vault-input text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Password</label>
                        <x-password-input name="password" x-model="credForm.password" class="px-3 py-2 font-mono" />
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium vault-text-secondary">Extra Encrypted Fields (optional)</span>
                        <button type="button" @click="addExtraRow()" class="text-xs text-indigo-400 hover:text-indigo-300 cursor-pointer">+ Add field</button>
                    </div>
                    <template x-for="(row, idx) in credForm.extraRows" :key="idx">
                        <div class="flex items-center gap-2">
                            <input type="text" x-model="row.key" placeholder="Key (e.g. api_key)" class="w-1/3 px-2.5 py-1.5 rounded-lg vault-input text-xs">
                            <input type="text" :name="row.key ? `extra_data[${row.key}]` : ''" x-model="row.value" placeholder="Value" class="flex-1 px-2.5 py-1.5 rounded-lg vault-input text-xs">
                            <button type="button" @click="removeExtraRow(idx)" class="text-rose-400 px-2 text-xs cursor-pointer">&times;</button>
                        </div>
                    </template>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="credModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-medium vault-text-secondary hover:vault-text cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer">Save Credential</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
