@extends('layouts.app')

@section('title', 'Entries — ' . $space->name)

@section('content')
@include('partials.space-header')

<div x-data="{ search: '', ...entryModal(@js($space->resolvedFieldTemplates())) }" class="space-y-6">
    {{-- Filter Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('spaces.entries.index', $space) }}"
                class="px-3 py-1.5 rounded-lg text-xs font-medium border transition {{ !$type ? 'vault-btn' : 'vault-surface vault-border vault-text-secondary hover:vault-text' }}"
            >
                All
            </a>
            @php
                $entryTypeOptions = $space->allEntryTypeOptions();
            @endphp
            @foreach ($entryTypeOptions as $typeSlug => $typeLabel)
                <a
                    href="{{ route('spaces.entries.index', [$space, 'type' => $typeSlug]) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium border transition {{ $type === $typeSlug ? 'vault-btn' : 'vault-surface vault-border vault-text-secondary hover:vault-text' }}"
                >
                    {{ $typeLabel }}
                </a>
            @endforeach
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <input
                type="search"
                x-model="search"
                placeholder="Search entries..."
                class="w-full sm:w-48 px-3 py-2 rounded-xl vault-input text-xs min-h-[40px]"
            >
            @php
                $defaultEntryType = $type ?: (array_key_first($entryTypeOptions) ?? 'project');
            @endphp
            <button
                @click="openCreate('{{ route('spaces.entries.store', $space) }}', '{{ $defaultEntryType }}')"
                type="button"
                class="px-3.5 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer shrink-0 min-h-[40px]"
            >
                + New Entry
            </button>
        </div>
    </div>

    {{-- Entries List --}}
    @if ($entries->isEmpty())
        <div class="vault-surface border vault-border rounded-xl p-8 text-center text-sm vault-text-muted">
            No entries found in this space.
        </div>
    @else
        <div class="space-y-4">
            @foreach ($entries as $entry)
                @php
                    $meta = $entry->metadata ?? [];
                    $progress = isset($meta['progress']) ? (int) $meta['progress'] : null;
                    $entrySearch = strtolower(implode(' ', array_filter([
                        $entry->title,
                        $entry->url,
                        $entry->notes,
                        $meta['platform'] ?? null,
                        $meta['category'] ?? null,
                    ])));
                @endphp
                <div
                    x-show="!search.trim() || @js($entrySearch).includes(search.trim().toLowerCase())"
                    style="--space-color: {{ $space->color_code }}"
                    class="vault-surface border vault-border rounded-xl p-5 space-y-4"
                >
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <a href="{{ route('spaces.entries.show', [$space, $entry]) }}" class="text-base font-semibold vault-text hover:underline">
                                    {{ $entry->title }}
                                </a>
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-medium space-badge">
                                    {{ $entry->typeLabel($space) }}
                                </span>
                                @if ($entry->credentials->isNotEmpty())
                                    <a href="{{ route('spaces.entries.show', [$space, $entry]) }}" class="px-2 py-0.5 rounded-md text-[11px] vault-inner vault-text-secondary border vault-border hover:vault-text">
                                        {{ $entry->credentials->count() }} {{ Str::plural('credential', $entry->credentials->count()) }}
                                    </a>
                                @endif
                                @if ($entry->attachments->isNotEmpty())
                                    <a href="{{ route('spaces.entries.show', [$space, $entry]) }}" class="px-2 py-0.5 rounded-md text-[11px] vault-inner vault-text-secondary border vault-border hover:vault-text">
                                        {{ $entry->attachments->count() }} {{ Str::plural('file', $entry->attachments->count()) }}
                                    </a>
                                @endif
                                @if (!empty($entry->sections))
                                    <a href="{{ route('spaces.entries.show', [$space, $entry]) }}" class="px-2 py-0.5 rounded-md text-[11px] vault-inner vault-text-secondary border vault-border hover:vault-text">
                                        {{ count($entry->sections) }} {{ Str::plural('object', count($entry->sections)) }}
                                    </a>
                                @endif
                                @if (!empty($meta['platform']))
                                    <span class="px-2 py-0.5 rounded-md text-[11px] vault-inner vault-text-secondary border vault-border">
                                        {{ $meta['platform'] }}
                                    </span>
                                @endif
                                @if (!empty($meta['category']))
                                    <span class="px-2 py-0.5 rounded-md text-[11px] vault-inner vault-text-muted border vault-border">
                                        {{ $meta['category'] }}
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

                        <div class="flex items-center gap-2 shrink-0 text-xs">
                            <form method="POST" action="{{ route('spaces.entries.toggle-pin', [$space, $entry]) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="px-2.5 py-1 rounded-lg border vault-border transition cursor-pointer {{ $entry->is_pinned ? 'bg-indigo-500/15 border-indigo-500/40 text-indigo-300' : 'vault-text-muted hover:vault-text' }}">
                                    {{ $entry->is_pinned ? 'Pinned' : 'Pin' }}
                                </button>
                            </form>
                            <a
                                href="{{ route('spaces.entries.show', [$space, $entry]) }}"
                                class="px-2.5 py-1 rounded-lg vault-btn"
                            >
                                Details &rarr;
                            </a>
                            <button
                                @click="openEdit('{{ route('spaces.entries.update', [$space, $entry]) }}', @js($entry))"
                                type="button"
                                class="px-2.5 py-1 rounded-lg vault-btn cursor-pointer"
                            >
                                Edit
                            </button>
                            <form method="POST" action="{{ route('spaces.entries.destroy', [$space, $entry]) }}" onsubmit="return confirm('Delete this entry?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded-lg text-rose-400 hover:bg-rose-500/10 transition cursor-pointer">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Course Progress Bar --}}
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

                    {{-- Other Metadata Badges --}}
                    @php
                        $extraMeta = collect($meta)->except(['platform', 'category', 'syllabus', 'progress']);
                    @endphp
                    @if ($extraMeta->isNotEmpty())
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                            @foreach ($extraMeta as $mKey => $mVal)
                                @php
                                    $valStr = is_array($mVal) ? json_encode($mVal) : (string) $mVal;
                                    $isUrl = str_starts_with($valStr, 'http://') || str_starts_with($valStr, 'https://');
                                @endphp
                                <div class="px-3 py-2 rounded-lg vault-inner border vault-border text-xs flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-[10px] uppercase tracking-wider vault-text-muted">{{ str_replace('_', ' ', $mKey) }}</div>
                                        @if ($isUrl)
                                            <a href="{{ $valStr }}" target="_blank" rel="noopener noreferrer" class="text-indigo-400 hover:underline font-medium break-all mt-0.5 block">
                                                {{ $valStr }} &#8599;
                                            </a>
                                        @else
                                            <div class="vault-text font-medium break-words mt-0.5">{{ $valStr }}</div>
                                        @endif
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

                    {{-- Linked Credentials & Clients Summary (1-glance view without exposing secrets) --}}
                    @if ($entry->credentials->isNotEmpty() || $entry->partners->isNotEmpty())
                        <div class="pt-2 border-t vault-border flex flex-wrap items-center gap-1.5 text-[11px]">
                            <span class="vault-text-muted mr-1">Connected:</span>
                            @foreach ($entry->partners as $linkedPartner)
                                <a
                                    href="{{ route('spaces.entries.show', [$space, $entry]) }}"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg vault-inner border vault-border hover:border-[#3B4252] transition"
                                >
                                    <span class="vault-text-muted">Client:</span>
                                    <span class="vault-text font-medium">{{ $linkedPartner->name }}</span>
                                </a>
                            @endforeach
                            @foreach ($entry->credentials as $linkedCred)
                                <a
                                    href="{{ route('spaces.entries.show', [$space, $entry]) }}"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg vault-inner border vault-border hover:border-[#3B4252] transition"
                                >
                                    <span class="vault-text-muted">{{ $linkedCred->typeLabel($space) }}:</span>
                                    <span class="vault-text font-medium">{{ $linkedCred->label }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- Create/Edit Entry Modal (Bottom sheet on mobile, centered on md+) --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-4 bg-black/60 backdrop-blur-xs">
        <div
            @click.outside="open = false"
            style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom));"
            class="w-full max-w-lg vault-surface border vault-border rounded-t-2xl md:rounded-2xl p-6 md:pb-6 space-y-4 max-h-[90dvh] overflow-y-auto md:my-8"
        >
            <div class="w-10 h-1 rounded-full bg-zinc-600/50 mx-auto md:hidden"></div>
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold vault-text" x-text="isEdit ? 'Edit Entry' : 'New Entry'"></h2>
                <button @click="open = false" class="vault-text-secondary hover:vault-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center -mr-2">&times;</button>
            </div>

            <form :action="actionUrl" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Title</label>
                        <input type="text" name="title" x-model="form.title" required class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Type</label>
                        <x-select
                            name="type"
                            x-model="form.type"
                            placeholder=""
                            :options="$entryTypeOptions"
                        />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1">URL (optional)</label>
                    <input type="url" name="url" x-model="form.url" placeholder="https://..." class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                </div>

                {{-- Course-specific Metadata --}}
                <template x-if="form.type === 'course'">
                    <div class="p-3.5 rounded-xl vault-inner border vault-border space-y-3">
                        <div class="text-xs font-semibold vault-text">Course Details</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] vault-text-secondary mb-1">Platform</label>
                                <input type="text" name="metadata[platform]" x-model="form.course.platform" placeholder="Udemy, Laracasts..." class="w-full px-2.5 py-1.5 rounded-lg vault-input text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] vault-text-secondary mb-1">Category</label>
                                <input type="text" name="metadata[category]" x-model="form.course.category" placeholder="Backend, Design..." class="w-full px-2.5 py-1.5 rounded-lg vault-input text-xs">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] vault-text-secondary mb-1">Syllabus / Topics</label>
                            <input type="text" name="metadata[syllabus]" x-model="form.course.syllabus" class="w-full px-2.5 py-1.5 rounded-lg vault-input text-xs">
                        </div>
                        <div>
                            <div class="flex justify-between text-[11px] vault-text-secondary mb-1">
                                <span>Progress</span>
                                <span x-text="`${form.course.progress}%`"></span>
                            </div>
                            <input type="range" min="0" max="100" name="metadata[progress]" x-model="form.course.progress" class="w-full accent-indigo-500">
                        </div>
                    </div>
                </template>

                {{-- Dynamic Custom Key-Value Metadata --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium vault-text-secondary">Custom Metadata Fields</span>
                        <button type="button" @click="addMetaRow()" class="text-xs text-indigo-400 hover:text-indigo-300 cursor-pointer">+ Add field</button>
                    </div>
                    <template x-for="(row, idx) in form.customMeta" :key="idx">
                        <div class="flex items-center gap-2">
                            <input type="text" x-model="row.key" placeholder="Key" class="w-1/3 px-2.5 py-1.5 rounded-lg vault-input text-xs">
                            <input type="text" :name="row.key ? `metadata[${row.key}]` : ''" x-model="row.value" placeholder="Value" class="flex-1 px-2.5 py-1.5 rounded-lg vault-input text-xs">
                            <button type="button" @click="removeMetaRow(idx)" class="text-rose-400 px-2 text-xs cursor-pointer">&times;</button>
                        </div>
                    </template>
                </div>

                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1">Notes</label>
                    <textarea name="notes" x-model="form.notes" rows="3" class="w-full px-3 py-2 rounded-xl vault-input text-sm"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="open = false" class="px-4 py-2 rounded-xl text-xs font-medium vault-text-secondary hover:vault-text cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer">Save Entry</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
