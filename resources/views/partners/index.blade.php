@extends('layouts.app')

@section('title', 'Partners — ' . $space->name)

@section('content')
@include('partials.space-header')

<div
    x-data="{
        modalOpen: false,
        isEdit: false,
        actionUrl: '{{ route('spaces.partners.store', $space) }}',
        form: { name: '', role: '', phone: '', email: '', nid_or_voter_id: '', notes: '', socialRows: [] },
        openCreate() {
            this.isEdit = false;
            this.actionUrl = '{{ route('spaces.partners.store', $space) }}';
            this.form = { name: '', role: '', phone: '', email: '', nid_or_voter_id: '', notes: '', socialRows: [] };
            this.modalOpen = true;
        },
        openEdit(url, partner) {
            this.isEdit = true;
            this.actionUrl = url;
            const links = partner.social_links ?? {};
            this.form = {
                name: partner.name ?? '',
                role: partner.role ?? '',
                phone: partner.phone ?? '',
                email: partner.email ?? '',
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
        <h2 class="text-sm font-semibold text-zinc-300">Partners & Team Profiles ({{ $partners->count() }})</h2>
        <button
            @click="openCreate()"
            type="button"
            class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-zinc-100 text-zinc-950 hover:bg-white transition cursor-pointer"
        >
            + Add Partner
        </button>
    </div>

    @if ($partners->isEmpty())
        <div class="bg-[#111114] border border-[#27272A] rounded-xl p-8 text-center text-sm text-zinc-500">
            No partners added to this space yet.
        </div>
    @else
        <div class="space-y-4">
            @foreach ($partners as $partner)
                <div
                    x-data="partnerNid('{{ route('partners.reveal-nid', $partner) }}')"
                    class="bg-[#111114] border border-[#27272A] rounded-xl p-5 space-y-4"
                >
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h3 class="text-base font-semibold text-white">{{ $partner->name }}</h3>
                                @if ($partner->role)
                                    <span class="px-2 py-0.5 rounded-md text-[11px] bg-zinc-800 text-zinc-300 border border-zinc-700">
                                        {{ $partner->role }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-4 text-xs text-zinc-400">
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
                                            <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="px-2 py-0.5 rounded bg-[#09090B] border border-[#27272A] text-[11px] text-indigo-400 hover:underline">
                                                {{ ucfirst($platform) }}
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            @endif

                            @if ($partner->notes)
                                <p class="text-xs text-zinc-400 pt-1">{{ $partner->notes }}</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0 text-xs">
                            <button
                                @click="reveal()"
                                :disabled="loading"
                                type="button"
                                class="px-3 py-1.5 rounded-lg border transition cursor-pointer"
                                :class="revealed ? 'bg-amber-950/60 border-amber-700/60 text-amber-200' : 'bg-zinc-900 border-[#27272A] text-zinc-200 hover:bg-zinc-800'"
                            >
                                <span x-show="!loading && !revealed">Reveal NID</span>
                                <span x-show="loading" x-cloak>Loading...</span>
                                <span x-show="!loading && revealed" x-cloak x-text="`Hide (${countdown}s)`"></span>
                            </button>

                            <button
                                @click="openEdit('{{ route('spaces.partners.update', [$space, $partner]) }}', @js($partner))"
                                type="button"
                                class="px-2.5 py-1.5 rounded-lg bg-zinc-800 text-zinc-200 hover:bg-zinc-700 transition cursor-pointer"
                            >
                                Edit
                            </button>

                            <form method="POST" action="{{ route('spaces.partners.destroy', [$space, $partner]) }}" onsubmit="return confirm('Remove this partner?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-rose-400 hover:bg-rose-950/50 transition cursor-pointer">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Revealed NID Box --}}
                    <div x-show="revealed" x-cloak class="bg-[#09090B] border border-amber-800/50 rounded-lg px-3.5 py-2.5 flex items-center justify-between text-xs">
                        <span class="text-zinc-400">NID / Voter ID:</span>
                        <span class="font-mono text-amber-200 font-semibold" x-text="nid"></span>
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

    {{-- Create/Edit Partner Modal --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-xs overflow-y-auto">
        <div @click.outside="modalOpen = false" class="w-full max-w-lg bg-[#111114] border border-[#27272A] rounded-2xl p-6 space-y-4 my-8">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-white" x-text="isEdit ? 'Edit Partner' : 'Add Partner'"></h2>
                <button @click="modalOpen = false" class="text-zinc-400 hover:text-white cursor-pointer">&times;</button>
            </div>

            <form :action="actionUrl" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-zinc-300 mb-1">Full Name</label>
                        <input type="text" name="name" x-model="form.name" required class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-300 mb-1">Role</label>
                        <input type="text" name="role" x-model="form.role" class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-zinc-300 mb-1">Phone</label>
                        <input type="text" name="phone" x-model="form.phone" class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-300 mb-1">Email</label>
                        <input type="email" name="email" x-model="form.email" class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-zinc-300 mb-1">NID / Voter ID (Encrypted)</label>
                    <input type="text" name="nid_or_voter_id" x-model="form.nid_or_voter_id" class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white font-mono">
                    <p x-show="isEdit" class="mt-1 text-[11px] text-zinc-500">Leave NID blank to keep existing.</p>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-zinc-300">Social Links</span>
                        <button type="button" @click="addSocialRow()" class="text-xs text-indigo-400 hover:text-indigo-300 cursor-pointer">+ Add link</button>
                    </div>
                    <template x-for="(row, idx) in form.socialRows" :key="idx">
                        <div class="flex items-center gap-2">
                            <input type="text" x-model="row.key" placeholder="Platform (e.g. linkedin)" class="w-1/3 px-2.5 py-1.5 rounded-lg bg-[#09090B] border border-[#27272A] text-xs text-white">
                            <input type="url" :name="row.key ? `social_links[${row.key}]` : ''" x-model="row.value" placeholder="https://..." class="flex-1 px-2.5 py-1.5 rounded-lg bg-[#09090B] border border-[#27272A] text-xs text-white">
                            <button type="button" @click="removeSocialRow(idx)" class="text-rose-400 px-2 text-xs cursor-pointer">&times;</button>
                        </div>
                    </template>
                </div>

                <div>
                    <label class="block text-xs font-medium text-zinc-300 mb-1">Notes</label>
                    <textarea name="notes" x-model="form.notes" rows="2" class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl text-xs font-medium text-zinc-300 bg-zinc-800 hover:bg-zinc-700 cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-zinc-100 text-zinc-950 hover:bg-white cursor-pointer">Save Partner</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
