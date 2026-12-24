@extends('layouts.app')

@section('title', 'Partners — ' . $space->name)

@section('content')
@include('partials.space-header')

<div
    x-data="{
        modalOpen: false,
        isEdit: false,
        actionUrl: '{{ route('spaces.partners.store', $space) }}',
        form: { entry_id: '', name: '', role: '', phone: '', email: '', address: '', nid_or_voter_id: '', notes: '', socialRows: [] },
        openCreate() {
            this.isEdit = false;
            this.actionUrl = '{{ route('spaces.partners.store', $space) }}';
            this.form = { entry_id: '', name: '', role: '', phone: '', email: '', address: '', nid_or_voter_id: '', notes: '', socialRows: [] };
            this.modalOpen = true;
        },
        openEdit(url, partner) {
            this.isEdit = true;
            this.actionUrl = url;
            const links = partner.social_links ?? {};
            this.form = {
                entry_id: partner.entry_id ? String(partner.entry_id) : '',
                name: partner.name ?? '',
                role: partner.role ?? '',
                phone: partner.phone ?? '',
                email: partner.email ?? '',
                address: partner.address ?? '',
                nid_or_voter_id: '',
                notes: partner.notes ?? '',
                socialRows: Object.entries(links).map(([key, value]) => ({ key, value: String(value ?? '') })),
            };
            this.modalOpen = true;
        },
        addSocialRow() {
            this.form.socialRows.push({ key: '', value: '' });
        },
        removeSocialRow(i) {
            this.form.socialRows.splice(i, 1);
        }
    }"
    class="space-y-6"
>
    <div class="flex items-center justify-between gap-4">
        <h2 class="text-sm font-semibold vault-text-secondary">Partners & Team Profiles ({{ $partners->count() }})</h2>
        <button
            @click="openCreate()"
            type="button"
            class="px-3.5 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer"
        >
            + Add Partner
        </button>
    </div>

    @if ($partners->isEmpty())
        <div class="vault-surface border vault-border rounded-xl p-8 text-center text-sm vault-text-muted">
            No partners added to this space yet.
        </div>
    @else
        <div class="space-y-4">
            @foreach ($partners as $partner)
                <div
                    x-data="partnerNid('{{ route('partners.reveal-nid', $partner) }}')"
                    class="vault-surface border vault-border rounded-xl p-5 space-y-4"
                >
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <a href="{{ route('spaces.partners.show', [$space, $partner]) }}" class="text-base font-semibold vault-text hover:underline">{{ $partner->name }}</a>
                                @if ($partner->role)
                                    <span class="px-2 py-0.5 rounded-md text-[11px] vault-inner vault-text-secondary border vault-border">
                                        {{ $partner->role }}
                                    </span>
                                @endif
                                @if ($partner->entry)
                                    <a href="{{ route('spaces.entries.show', [$space, $partner->entry]) }}" class="px-2 py-0.5 rounded-md text-[11px] vault-inner vault-text-secondary border vault-border hover:vault-text">
                                        Project: {{ $partner->entry->title }}
                                    </a>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-4 text-xs vault-text-secondary">
                                @if ($partner->email)
                                    <span>{{ $partner->email }}</span>
                                @endif
                                @if ($partner->phone)
                                    <span class="font-mono">{{ $partner->phone }}</span>
                                @endif
                            </div>

                            @if (!empty($partner->social_links))
                                <div class="flex flex-wrap gap-2 pt-1">
                                    @foreach ($partner->social_links as $platform => $link)
                                        @if ($link)
                                            <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="px-2 py-0.5 rounded vault-inner border vault-border text-[11px] text-indigo-400 hover:underline">
                                                {{ ucfirst($platform) }}
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            @endif

                            @if ($partner->address)
                                <p class="text-xs vault-text-secondary">Address: {{ $partner->address }}</p>
                            @endif

                            @if ($partner->notes)
                                <p class="text-xs vault-text-secondary pt-1">{{ $partner->notes }}</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0 text-xs">
                            <button
                                @click="reveal()"
                                :disabled="loading"
                                type="button"
                                class="px-3 py-1.5 rounded-lg border transition cursor-pointer"
                                :class="revealed ? 'bg-amber-500/10 border-amber-500/40 text-amber-300' : 'vault-btn'"
                            >
                                <span x-show="!loading && !revealed">Reveal NID</span>
                                <span x-show="loading" x-cloak>Loading...</span>
                                <span x-show="!loading && revealed" x-cloak x-text="`Hide (${countdown}s)`"></span>
                            </button>

                            <a
                                href="{{ route('spaces.partners.show', [$space, $partner]) }}"
                                class="px-2.5 py-1.5 rounded-lg vault-btn"
                            >
                                Details &rarr;
                            </a>

                            <button
                                @click="openEdit('{{ route('spaces.partners.update', [$space, $partner]) }}', @js($partner))"
                                type="button"
                                class="px-2.5 py-1.5 rounded-lg vault-btn cursor-pointer"
                            >
                                Edit
                            </button>

                            <form method="POST" action="{{ route('spaces.partners.destroy', [$space, $partner]) }}" onsubmit="return confirm('Remove this partner?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-rose-400 hover:bg-rose-500/10 transition cursor-pointer">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Revealed NID Box --}}
                    <div x-show="revealed" x-cloak class="vault-inner border border-amber-500/30 rounded-lg px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                        <span class="vault-text-secondary">NID / Voter ID:</span>
                        <div class="flex items-center gap-3">
                            <span class="font-mono text-amber-300 font-semibold" x-text="nid"></span>
                            <button
                                type="button"
                                @click="if (nid && nid !== 'Not provided') { navigator.clipboard?.writeText(nid); $store.toast.show('NID copied!', 'success'); }"
                                class="text-[11px] vault-text-secondary hover:vault-text cursor-pointer"
                            >
                                Copy
                            </button>
                        </div>
                    </div>

                    @include('partials.attachments', [
                        'attachableType' => 'partner',
                        'attachableId' => $partner->id,
                        'attachments' => $partner->attachments,
                        'title' => 'Partner Documents (NID / Agreements)',
                    ])
                </div>
            @endforeach
        </div>
    @endif

    {{-- Create/Edit Partner Modal (Bottom sheet on mobile, centered on md+) --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-4 bg-black/60 backdrop-blur-xs">
        <div
            @click.outside="modalOpen = false"
            style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom));"
            class="w-full max-w-lg vault-surface border vault-border rounded-t-2xl md:rounded-2xl p-6 md:pb-6 space-y-4 max-h-[90dvh] overflow-y-auto md:my-8"
        >
            <div class="w-10 h-1 rounded-full bg-zinc-600/50 mx-auto md:hidden"></div>
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold vault-text" x-text="isEdit ? 'Edit Partner' : 'Add Partner'"></h2>
                <button @click="modalOpen = false" class="vault-text-secondary hover:vault-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center -mr-2">&times;</button>
            </div>

            <form :action="actionUrl" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Full Name</label>
                        <input type="text" name="name" x-model="form.name" required class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Role</label>
                        <input type="text" name="role" x-model="form.role" class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1">Linked Project / Entry (optional)</label>
                    <x-select
                        name="entry_id"
                        x-model="form.entry_id"
                        placeholder="— Space-level partner —"
                        :options="$entries->mapWithKeys(fn ($e) => [$e->id => $e->title . ' (' . $e->typeLabel($space) . ')'])->all()"
                    />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Phone</label>
                        <input type="text" name="phone" x-model="form.phone" class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Email</label>
                        <input type="email" name="email" x-model="form.email" class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1">Address</label>
                    <input type="text" name="address" x-model="form.address" class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1">NID / Voter ID (Encrypted)</label>
                    <input type="text" name="nid_or_voter_id" x-model="form.nid_or_voter_id" class="w-full px-3 py-2 rounded-xl vault-input text-sm font-mono">
                    <p x-show="isEdit" class="mt-1 text-[11px] vault-text-muted">Leave NID blank to keep existing.</p>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium vault-text-secondary">Social Links</span>
                        <button type="button" @click="addSocialRow()" class="text-xs text-indigo-400 hover:text-indigo-300 cursor-pointer">+ Add link</button>
                    </div>
                    <template x-for="(row, idx) in form.socialRows" :key="idx">
                        <div class="flex items-center gap-2">
                            <input type="text" x-model="row.key" placeholder="Platform (e.g. linkedin)" class="w-1/3 px-2.5 py-1.5 rounded-lg vault-input text-xs">
                            <input type="url" :name="row.key ? `social_links[${row.key}]` : ''" x-model="row.value" placeholder="https://..." class="flex-1 px-2.5 py-1.5 rounded-lg vault-input text-xs">
                            <button type="button" @click="removeSocialRow(idx)" class="text-rose-400 px-2 text-xs cursor-pointer">&times;</button>
                        </div>
                    </template>
                </div>

                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1">Notes</label>
                    <textarea name="notes" x-model="form.notes" rows="2" class="w-full px-3 py-2 rounded-xl vault-input text-sm"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl text-xs font-medium vault-text-secondary hover:vault-text cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer">Save Partner</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
