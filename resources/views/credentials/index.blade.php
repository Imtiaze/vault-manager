@extends('layouts.app')

@section('title', 'Credentials — ' . $space->name)

@section('content')
@include('partials.space-header')

<div
    x-data="{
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
                class="px-3 py-1.5 rounded-lg text-xs font-medium border transition {{ !$type ? 'bg-zinc-100 text-zinc-950 border-zinc-100' : 'bg-[#111114] text-zinc-400 border-[#27272A] hover:text-white' }}"
            >
                All
            </a>
            @foreach (\App\Enums\CredentialType::cases() as $credType)
                <a
                    href="{{ route('spaces.credentials.index', [$space, 'type' => $credType->value]) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium border transition {{ $type === $credType->value ? 'bg-zinc-100 text-zinc-950 border-zinc-100' : 'bg-[#111114] text-zinc-400 border-[#27272A] hover:text-white' }}"
                >
                    {{ $credType->label() }}
                </a>
            @endforeach
        </div>

        <button
            @click="openCreate()"
            type="button"
            class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-zinc-100 text-zinc-950 hover:bg-white transition cursor-pointer shrink-0"
        >
            + Add Credential
        </button>
    </div>

    {{-- Credential Cards --}}
    @if ($credentials->isEmpty())
        <div class="bg-[#111114] border border-[#27272A] rounded-xl p-8 text-center text-sm text-zinc-500">
            No credentials stored in this space yet.
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @foreach ($credentials as $credential)
                <div
                    x-data="credentialCard('{{ route('credentials.reveal', $credential) }}', '{{ route('credentials.copy', $credential) }}')"
                    style="--space-color: {{ $space->color_code }}"
                    class="bg-[#111114] border border-[#27272A] rounded-xl p-5 space-y-4 flex flex-col justify-between"
                >
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="text-base font-semibold text-white truncate">{{ $credential->label }}</h3>
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium space-badge">
                                        {{ $credential->credential_type->label() }}
                                    </span>
                                </div>
                                @if ($credential->entry)
                                    <p class="mt-1 text-xs text-zinc-400">Linked Entry: <span class="text-zinc-200">{{ $credential->entry->title }}</span></p>
                                @endif
                            </div>

                            <button
                                @click="reveal()"
                                :disabled="loading"
                                type="button"
                                class="px-3 py-1.5 rounded-lg text-xs font-medium border transition cursor-pointer shrink-0"
                                :class="revealed ? 'bg-amber-950/60 border-amber-700/60 text-amber-200' : 'bg-zinc-900 border-[#27272A] text-zinc-200 hover:bg-zinc-800'"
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
                                    <div class="bg-[#09090B] border border-[#27272A] rounded-lg px-3 py-2 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="text-[10px] uppercase tracking-wider text-zinc-500">Host / URL</div>
                                            <div class="text-zinc-200 font-mono truncate">{{ $credential->host_or_url }}</div>
                                        </div>
                                        <button @click="copy('host_or_url', 'Host/URL')" type="button" class="text-[11px] text-zinc-400 hover:text-white cursor-pointer shrink-0">Copy</button>
                                    </div>
                                @endif
                                @if ($credential->database_name)
                                    <div class="bg-[#09090B] border border-[#27272A] rounded-lg px-3 py-2 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="text-[10px] uppercase tracking-wider text-zinc-500">Database</div>
                                            <div class="text-zinc-200 font-mono truncate">{{ $credential->database_name }}</div>
                                        </div>
                                        <button @click="copy('database_name', 'Database')" type="button" class="text-[11px] text-zinc-400 hover:text-white cursor-pointer shrink-0">Copy</button>
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- Masked / Revealed Secrets --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                            <div class="bg-[#09090B] border border-[#27272A] rounded-lg px-3 py-2 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-[10px] uppercase tracking-wider text-zinc-500">Username</div>
                                    <div class="text-zinc-100 font-mono truncate" x-text="revealed ? (secrets.username || '—') : '••••••••'"></div>
                                </div>
                                <button @click="copy('username', 'Username')" type="button" class="text-[11px] text-zinc-400 hover:text-white cursor-pointer shrink-0">Copy</button>
                            </div>

                            <div class="bg-[#09090B] border border-[#27272A] rounded-lg px-3 py-2 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-[10px] uppercase tracking-wider text-zinc-500">Password</div>
                                    <div class="text-zinc-100 font-mono truncate" x-text="revealed ? (secrets.password || '—') : '••••••••••••'"></div>
                                </div>
                                <button @click="copy('password', 'Password')" type="button" class="text-[11px] text-zinc-400 hover:text-white cursor-pointer shrink-0">Copy</button>
                            </div>
                        </div>

                        {{-- Revealed Extra Data --}}
                        <template x-if="revealed && secrets.extra_data && Object.keys(secrets.extra_data).length > 0">
                            <div class="bg-[#09090B] border border-[#27272A] rounded-lg p-3 text-xs space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] uppercase tracking-wider text-zinc-500">Extra Encrypted Data</span>
                                    <button @click="copy('extra_data', 'Extra Data')" type="button" class="text-[11px] text-zinc-400 hover:text-white cursor-pointer">Copy JSON</button>
                                </div>
                                <pre class="text-zinc-300 font-mono text-[11px] overflow-x-auto" x-text="JSON.stringify(secrets.extra_data, null, 2)"></pre>
                            </div>
                        </template>
                    </div>

                    <div class="pt-3 border-t border-[#27272A] flex items-center justify-end gap-2 text-xs">
                        <button
                            @click="openEdit('{{ route('spaces.credentials.update', [$space, $credential]) }}', @js($credential))"
                            type="button"
                            class="px-2.5 py-1 rounded-lg bg-zinc-800 text-zinc-200 hover:bg-zinc-700 transition cursor-pointer"
                        >
                            Edit
                        </button>
                        <form method="POST" action="{{ route('spaces.credentials.destroy', [$space, $credential]) }}" onsubmit="return confirm('Delete this credential?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2.5 py-1 rounded-lg text-rose-400 hover:bg-rose-950/50 transition cursor-pointer">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Create/Edit Modal --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-xs overflow-y-auto">
        <div @click.outside="modalOpen = false" class="w-full max-w-lg bg-[#111114] border border-[#27272A] rounded-2xl p-6 space-y-4 my-8">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-white" x-text="isEdit ? 'Edit Credential' : 'Add Credential'"></h2>
                <button @click="modalOpen = false" class="text-zinc-400 hover:text-white cursor-pointer">&times;</button>
            </div>

            <form :action="actionUrl" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-zinc-300 mb-1">Label</label>
                        <input type="text" name="label" x-model="form.label" required placeholder="e.g. Production MySQL" class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-300 mb-1">Type</label>
                        <select name="credential_type" x-model="form.credential_type" class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white">
                            @foreach (\App\Enums\CredentialType::cases() as $credType)
                                <option value="{{ $credType->value }}">{{ $credType->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-zinc-300 mb-1">Linked Entry (optional)</label>
                    <select name="entry_id" x-model="form.entry_id" class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white">
                        <option value="">— Space-level credential —</option>
                        @foreach ($entries as $entryOption)
                            <option value="{{ $entryOption->id }}">{{ $entryOption->title }} ({{ $entryOption->type->label() }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-zinc-300 mb-1">Host or URL</label>
                        <input type="text" name="host_or_url" x-model="form.host_or_url" class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-300 mb-1">Database Name</label>
                        <input type="text" name="database_name" x-model="form.database_name" class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-zinc-300 mb-1">Username</label>
                        <input type="text" name="username" x-model="form.username" class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-300 mb-1">Password</label>
                        <input type="password" name="password" x-model="form.password" class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white font-mono">
                        <p x-show="isEdit" class="mt-1 text-[11px] text-zinc-500">Leave password blank to keep existing.</p>
                    </div>
                </div>

                {{-- Optional Extra Data Key/Value --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-zinc-300">Extra Encrypted Fields (optional)</span>
                        <button type="button" @click="addExtraRow()" class="text-xs text-indigo-400 hover:text-indigo-300 cursor-pointer">+ Add field</button>
                    </div>
                    <template x-for="(row, idx) in form.extraRows" :key="idx">
                        <div class="flex items-center gap-2">
                            <input type="text" x-model="row.key" placeholder="Key (e.g. port)" class="w-1/3 px-2.5 py-1.5 rounded-lg bg-[#09090B] border border-[#27272A] text-xs text-white">
                            <input type="text" :name="row.key ? `extra_data[${row.key}]` : ''" x-model="row.value" placeholder="Value" class="flex-1 px-2.5 py-1.5 rounded-lg bg-[#09090B] border border-[#27272A] text-xs text-white">
                            <button type="button" @click="removeExtraRow(idx)" class="text-rose-400 px-2 text-xs cursor-pointer">&times;</button>
                        </div>
                    </template>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl text-xs font-medium text-zinc-300 bg-zinc-800 hover:bg-zinc-700 cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-zinc-100 text-zinc-950 hover:bg-white cursor-pointer">Save Credential</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
