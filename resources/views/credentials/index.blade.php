@extends('layouts.app')

@section('title', 'Credentials — ' . $space->name)

@section('content')
@include('partials.space-header')

<div
    x-data="{
        search: '',
        modalOpen: false,
        isEdit: false,
        actionUrl: '{{ route('spaces.credentials.store', $space) }}',
        form: {
            entry_id: '',
            label: '',
            credential_type: 'database',
            host_or_url: '',
            database_name: '',
            username: '',
            password: '',
            extraRows: []
        },
        openCreate() {
            this.isEdit = false;
            this.actionUrl = '{{ route('spaces.credentials.store', $space) }}';
            this.form = {
                entry_id: '',
                label: '',
                credential_type: '{{ $type ?: 'database' }}',
                host_or_url: '',
                database_name: '',
                username: '',
                password: '',
                extraRows: []
            };
            this.modalOpen = true;
        },
        openEdit(url, cred) {
            this.isEdit = true;
            this.actionUrl = url;
            this.form = {
                entry_id: cred.entry_id ? String(cred.entry_id) : '',
                label: cred.label ?? '',
                credential_type: cred.credential_type ?? 'database',
                host_or_url: cred.host_or_url ?? '',
                database_name: cred.database_name ?? '',
                username: '',
                password: '',
                extraRows: []
            };
            this.modalOpen = true;
        },
        addExtraRow() {
            this.form.extraRows.push({ key: '', value: '' });
        },
        removeExtraRow(i) {
            this.form.extraRows.splice(i, 1);
        }
    }"
    class="space-y-6"
>
    {{-- Filter Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('spaces.credentials.index', $space) }}"
                class="px-3 py-1.5 rounded-lg text-xs font-medium border transition {{ !$type ? 'vault-btn' : 'vault-surface vault-border vault-text-secondary hover:vault-text' }}"
            >
                All
            </a>
            @php
                $credentialTypeOptions = $space->allCredentialTypeOptions();
            @endphp
            @foreach ($credentialTypeOptions as $credSlug => $credLabel)
                <a
                    href="{{ route('spaces.credentials.index', [$space, 'type' => $credSlug]) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium border transition {{ $type === $credSlug ? 'vault-btn' : 'vault-surface vault-border vault-text-secondary hover:vault-text' }}"
                >
                    {{ $credLabel }}
                </a>
            @endforeach
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <input
                type="search"
                x-model="search"
                placeholder="Search credentials..."
                class="w-full sm:w-52 px-3 py-2 rounded-xl vault-input text-xs min-h-[40px]"
            >
            <button
                @click="openCreate()"
                type="button"
                class="px-3.5 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer shrink-0 min-h-[40px]"
            >
                + Add Credential
            </button>
        </div>
    </div>

    {{-- Credential Cards --}}
    @if ($credentials->isEmpty())
        <div class="vault-surface border vault-border rounded-xl p-8 text-center text-sm vault-text-muted">
            No credentials stored in this space yet.
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @foreach ($credentials as $credential)
                @php
                    $searchHaystack = strtolower(implode(' ', array_filter([
                        $credential->label,
                        $credential->host_or_url,
                        $credential->database_name,
                        $credential->entry?->title,
                        $credential->typeLabel($space),
                    ])));
                @endphp
                <div
                    x-data="credentialCard('{{ route('credentials.reveal', $credential) }}', '{{ route('credentials.copy', $credential) }}')"
                    x-show="!search.trim() || @js($searchHaystack).includes(search.trim().toLowerCase())"
                    style="--space-color: {{ $space->color_code }}"
                    class="vault-surface border vault-border rounded-xl p-5 space-y-4 flex flex-col justify-between"
                >
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="text-base font-semibold vault-text truncate">{{ $credential->label }}</h3>
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium space-badge">
                                        {{ $credential->typeLabel($space) }}
                                    </span>
                                </div>
                                @if ($credential->entry)
                                    <p class="mt-1 text-xs vault-text-secondary">Linked Entry: <span class="vault-text">{{ $credential->entry->title }}</span></p>
                                @endif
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

                        {{-- Non-secret Metadata --}}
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
                                                <a href="{{ $credential->host_or_url }}" target="_blank" rel="noopener noreferrer" class="text-[11px] text-indigo-400 hover:underline" title="Open URL">&#8599;</a>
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

                        {{-- Masked / Revealed Secrets --}}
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

                        {{-- Revealed Extra Data --}}
                        <template x-if="revealed && secrets.extra_data && Object.keys(secrets.extra_data).length > 0">
                            <div class="vault-inner border vault-border rounded-lg p-3 text-xs space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] uppercase tracking-wider vault-text-muted">Extra Encrypted Data</span>
                                    <button @click="copy('extra_data', 'Extra Data')" type="button" class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer">Copy JSON</button>
                                </div>
                                <pre class="vault-text-secondary font-mono text-[11px] overflow-x-auto" x-text="JSON.stringify(secrets.extra_data, null, 2)"></pre>
                            </div>
                        </template>
                    </div>

                    <div class="pt-3 border-t vault-border flex items-center justify-end gap-2 text-xs">
                        <button
                            @click="openEdit('{{ route('spaces.credentials.update', [$space, $credential]) }}', @js($credential))"
                            type="button"
                            class="px-2.5 py-1 rounded-lg vault-btn cursor-pointer"
                        >
                            Edit
                        </button>
                        <form method="POST" action="{{ route('spaces.credentials.destroy', [$space, $credential]) }}" onsubmit="return confirm('Delete this credential?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2.5 py-1 rounded-lg text-rose-400 hover:bg-rose-500/10 transition cursor-pointer">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Create/Edit Modal (Bottom sheet on mobile, centered on md+) --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-4 bg-black/60 backdrop-blur-xs">
        <div
            @click.outside="modalOpen = false"
            style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom));"
            class="w-full max-w-lg vault-surface border vault-border rounded-t-2xl md:rounded-2xl p-6 md:pb-6 space-y-4 max-h-[90dvh] overflow-y-auto md:my-8"
        >
            <div class="w-10 h-1 rounded-full bg-zinc-600/50 mx-auto md:hidden"></div>
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold vault-text" x-text="isEdit ? 'Edit Credential' : 'Add Credential'"></h2>
                <button @click="modalOpen = false" class="vault-text-secondary hover:vault-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center -mr-2">&times;</button>
            </div>

            <form :action="actionUrl" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Label</label>
                        <input type="text" name="label" x-model="form.label" required placeholder="e.g. Production MySQL" class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Type</label>
                        <x-select
                            name="credential_type"
                            x-model="form.credential_type"
                            placeholder=""
                            :options="$credentialTypeOptions"
                        />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1">Linked Entry (optional)</label>
                    <x-select
                        name="entry_id"
                        x-model="form.entry_id"
                        placeholder="— Space-level credential —"
                        :options="$entries->mapWithKeys(fn ($e) => [$e->id => $e->title . ' (' . $e->typeLabel($space) . ')'])->all()"
                    />
                </div>

                <div class="grid grid-cols-1 gap-4" :class="form.credential_type === 'database' ? 'sm:grid-cols-2' : ''">
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Host or URL</label>
                        <input type="text" name="host_or_url" x-model="form.host_or_url" placeholder="https://..." class="w-full px-3 py-2 rounded-xl vault-input text-sm font-mono">
                    </div>
                    <div x-show="form.credential_type === 'database'" x-cloak>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Database Name</label>
                        <input type="text" name="database_name" x-model="form.database_name" class="w-full px-3 py-2 rounded-xl vault-input text-sm font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Username</label>
                        <input type="text" name="username" x-model="form.username" class="w-full px-3 py-2 rounded-xl vault-input text-sm font-mono">
                        <p x-show="isEdit" class="mt-1 text-[11px] vault-text-muted">Leave blank to keep existing.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Password</label>
                        <x-password-input name="password" x-model="form.password" class="px-3 py-2 font-mono" />
                        <p x-show="isEdit" class="mt-1 text-[11px] vault-text-muted">Leave password blank to keep existing.</p>
                    </div>
                </div>

                {{-- Optional Extra Data Key/Value --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium vault-text-secondary">Extra Encrypted Fields (optional)</span>
                        <button type="button" @click="addExtraRow()" class="text-xs text-indigo-400 hover:text-indigo-300 cursor-pointer">+ Add field</button>
                    </div>
                    <template x-for="(row, idx) in form.extraRows" :key="idx">
                        <div class="flex items-center gap-2">
                            <input type="text" x-model="row.key" placeholder="Key (e.g. port)" class="w-1/3 px-2.5 py-1.5 rounded-lg vault-input text-xs">
                            <input type="text" :name="row.key ? `extra_data[${row.key}]` : ''" x-model="row.value" placeholder="Value" class="flex-1 px-2.5 py-1.5 rounded-lg vault-input text-xs">
                            <button type="button" @click="removeExtraRow(idx)" class="text-rose-400 px-2 text-xs cursor-pointer">&times;</button>
                        </div>
                    </template>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl text-xs font-medium vault-text-secondary hover:vault-text cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer">Save Credential</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
