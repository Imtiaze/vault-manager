@extends('layouts.app')

@section('title', 'Entries — ' . $space->name)

@section('content')
@include('partials.space-header')

<div
    x-data="{
        search: '',
        sectionAddOpen: false,
        sectionEditOpen: false,
        sectionEditAction: '',
        sectionEditDeleteAction: '',
        sectionEditLabel: '',
        sectionDeleteOpen: false,
        openSectionEdit(url, deleteUrl, label) {
            this.sectionEditAction = url;
            this.sectionEditDeleteAction = deleteUrl;
            this.sectionEditLabel = label;
            this.sectionEditOpen = true;
        },
        deleteEntryOpen: false,
        deleteEntryUrl: '',
        deleteEntryTitle: '',
        openDeleteEntry(url, title) {
            this.deleteEntryUrl = url;
            this.deleteEntryTitle = title;
            this.deleteEntryOpen = true;
        },
        ...entryModal(@js($space->resolvedFieldTemplates()))
    }"
    class="space-y-3.5"
>
    {{-- Filter Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
        <div class="flex flex-wrap items-center gap-1.5">
            <a
                href="{{ route('spaces.entries.index', $space) }}"
                class="px-2.5 py-1 rounded-lg text-[11px] font-medium border transition {{ !$type ? 'vault-btn' : 'vault-surface vault-border vault-text-secondary hover:vault-text' }}"
            >
                All
            </a>
            @php
                $entryTypeOptions = $space->allEntryTypeOptions();
            @endphp
            @foreach ($entryTypeOptions as $typeSlug => $typeLabel)
                <div class="inline-flex items-center rounded-lg border transition {{ $type === $typeSlug ? 'vault-btn' : 'vault-surface vault-border vault-text-secondary hover:vault-text' }}">
                    <a
                        href="{{ route('spaces.entries.index', [$space, 'type' => $typeSlug]) }}"
                        class="px-2.5 py-1 text-[11px] font-medium"
                    >
                        {{ $typeLabel }}
                    </a>
                    @if ($type === $typeSlug)
                        <button
                            type="button"
                            @click="openSectionEdit('{{ route('spaces.sections.update', [$space, $typeSlug]) }}', '{{ route('spaces.sections.destroy', [$space, $typeSlug]) }}', @js($typeLabel))"
                            title="Edit / Delete Section"
                            class="pr-2 pl-0.5 py-1 text-[11px] vault-text-muted hover:vault-text cursor-pointer"
                        >
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                        </button>
                    @endif
                </div>
            @endforeach
            <button
                type="button"
                @click="sectionAddOpen = true"
                title="Add New Section"
                class="px-2.5 py-1 rounded-lg text-[11px] font-medium border border-dashed vault-border vault-text-muted hover:vault-text hover:border-indigo-400/60 transition cursor-pointer"
            >
                + Section
            </button>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <input
                type="search"
                x-model="search"
                placeholder="Search entries..."
                class="w-full sm:w-44 px-2.5 py-1.5 rounded-lg vault-input text-xs"
            >
            @php
                $defaultEntryType = $type ?: (array_key_first($entryTypeOptions) ?? 'project');
            @endphp
            <button
                @click="openCreate('{{ route('spaces.entries.store', $space) }}', '{{ $defaultEntryType }}')"
                type="button"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold vault-btn cursor-pointer shrink-0"
            >
                + New Entry
            </button>
        </div>
    </div>

    {{-- Entries Grid --}}
    @if ($entries->isEmpty())
        <div class="vault-surface border vault-border rounded-xl p-6 text-center text-xs vault-text-muted">
            No entries found in this space.
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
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
                    class="vault-surface border vault-border rounded-xl p-3.5 space-y-2 flex flex-col justify-between"
                >
                    <div class="space-y-1.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex items-center gap-1.5 flex-wrap">
                                <a href="{{ route('spaces.entries.show', [$space, $entry]) }}" class="text-sm font-semibold vault-text hover:underline truncate">
                                    {{ $entry->title }}
                                </a>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-medium space-badge shrink-0">
                                    {{ $entry->typeLabel($space) }}
                                </span>
                                @if (!empty($entry->sections))
                                    <a href="{{ route('spaces.entries.show', [$space, $entry]) }}" class="px-1.5 py-0.5 rounded text-[10px] vault-inner vault-text-muted border vault-border hover:vault-text shrink-0">
                                        {{ count($entry->sections) }} {{ Str::plural('node', count($entry->sections)) }}
                                    </a>
                                @endif
                                @if ($entry->attachments->isNotEmpty())
                                    <a href="{{ route('spaces.entries.show', [$space, $entry]) }}" class="px-1.5 py-0.5 rounded text-[10px] vault-inner vault-text-muted border vault-border hover:vault-text shrink-0">
                                        {{ $entry->attachments->count() }} {{ Str::plural('file', $entry->attachments->count()) }}
                                    </a>
                                @endif
                            </div>

                            <div class="flex items-center gap-1 shrink-0">
                                <form method="POST" action="{{ route('spaces.entries.toggle-pin', [$space, $entry]) }}" class="inline-flex">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" title="{{ $entry->is_pinned ? 'Unpin' : 'Pin' }}" class="p-1 rounded-md border transition cursor-pointer {{ $entry->is_pinned ? 'bg-indigo-500/15 border-indigo-500/40 text-indigo-300' : 'vault-border vault-text-muted hover:vault-text' }}">
                                        <svg class="w-3.5 h-3.5" fill="{{ $entry->is_pinned ? 'currentColor' : 'none' }}" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" /></svg>
                                    </button>
                                </form>
                                <a
                                    href="{{ route('spaces.entries.show', [$space, $entry]) }}"
                                    title="Open Visual Map & Details"
                                    class="px-2 py-1 rounded-md vault-btn text-[11px] font-medium"
                                >
                                    Map &rarr;
                                </a>
                                <button
                                    @click="openEdit('{{ route('spaces.entries.update', [$space, $entry]) }}', @js($entry))"
                                    type="button"
                                    title="Edit"
                                    class="p-1 rounded-md vault-btn cursor-pointer"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                </button>
                                <button
                                    type="button"
                                    @click="openDeleteEntry('{{ route('spaces.entries.destroy', [$space, $entry]) }}', @js($entry->title))"
                                    title="Delete"
                                    class="p-1 rounded-md text-rose-400 hover:bg-rose-500/10 transition cursor-pointer"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                </button>
                            </div>
                        </div>

                        @if ($entry->url)
                            <div class="flex items-center gap-1.5 min-w-0">
                                <a href="{{ $entry->url }}" target="_blank" rel="noopener noreferrer" class="text-[11px] text-indigo-400 hover:underline truncate">
                                    {{ $entry->url }} &#8599;
                                </a>
                                <button
                                    type="button"
                                    onclick="window.vaultCopy(@js($entry->url), 'URL')"
                                    title="Copy URL"
                                    class="p-0.5 rounded vault-text-muted hover:vault-text cursor-pointer shrink-0"
                                >
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                                </button>
                            </div>
                        @endif

                        @if ($entry->notes)
                            <p class="text-[11px] vault-text-secondary line-clamp-2 whitespace-pre-line">{{ $entry->notes }}</p>
                        @endif
                    </div>

                    {{-- Course Progress Bar --}}
                    @if ($entry->type === 'course' && $progress !== null)
                        <div class="vault-inner border vault-border rounded-lg p-2 space-y-1">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="vault-text-secondary">Progress</span>
                                <span class="font-semibold vault-text">{{ $progress }}%</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full vault-surface overflow-hidden">
                                <div class="h-full rounded-full transition-all opacity-80" style="width: {{ min(100, max(0, $progress)) }}%; background-color: {{ $space->color_code }}"></div>
                            </div>
                        </div>
                    @endif

                    {{-- Compact Metadata Chips --}}
                    @php
                        $extraMeta = collect($meta)->except(['syllabus', 'progress']);
                    @endphp
                    @if ($extraMeta->isNotEmpty())
                        <div class="flex flex-wrap gap-1.5 pt-0.5">
                            @foreach ($extraMeta as $mKey => $mVal)
                                @php
                                    $valStr = is_array($mVal) ? json_encode($mVal) : (string) $mVal;
                                    $isUrl = str_starts_with($valStr, 'http://') || str_starts_with($valStr, 'https://');
                                @endphp
                                <div class="px-2 py-0.5 rounded-md vault-inner border vault-border text-[11px] inline-flex items-center gap-1.5 max-w-full">
                                    <span class="vault-text-muted text-[10px] uppercase shrink-0">{{ str_replace('_', ' ', $mKey) }}:</span>
                                    @if ($isUrl)
                                        <a href="{{ $valStr }}" target="_blank" rel="noopener noreferrer" class="text-indigo-400 hover:underline font-medium truncate">
                                            {{ $valStr }}
                                        </a>
                                    @else
                                        <span class="vault-text font-medium truncate">{{ $valStr }}</span>
                                    @endif
                                    <button
                                        type="button"
                                        onclick="window.vaultCopy(@js($valStr), @js(str_replace('_', ' ', $mKey)))"
                                        title="Copy"
                                        class="vault-text-muted hover:vault-text cursor-pointer shrink-0"
                                    >
                                        <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                                    </button>
                                </div>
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
                        <div
                            draggable="true"
                            @dragstart="startMetaDrag(idx, $event)"
                            @dragover.prevent="dragOverMetaIdx = idx"
                            @drop.prevent="dropMetaRow(idx)"
                            @dragend="dragMetaIdx = null; dragOverMetaIdx = null"
                            :class="dragOverMetaIdx === idx && dragMetaIdx !== idx ? 'ring-1 ring-indigo-400/60 rounded-lg' : ''"
                            class="flex items-center gap-1.5 transition"
                        >
                            <span title="Drag to reorder" class="vault-text-muted hover:vault-text cursor-grab active:cursor-grabbing px-0.5 shrink-0">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor"><path d="M7 4a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm6 0a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM7 8.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm6 0a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM7 13a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm6 0a1.5 1.5 0 110 3 1.5 1.5 0 010-3z"/></svg>
                            </span>
                            <input type="text" x-model="row.key" placeholder="Key" class="w-1/3 px-2.5 py-1.5 rounded-lg vault-input text-xs">
                            <input type="text" :name="row.key ? `metadata[${row.key}]` : ''" x-model="row.value" placeholder="Value" class="flex-1 px-2.5 py-1.5 rounded-lg vault-input text-xs">
                            <button type="button" @click="moveMetaRow(idx, -1)" :disabled="idx === 0" title="Move Up" class="p-1 rounded vault-text-muted hover:vault-text disabled:opacity-25 cursor-pointer disabled:cursor-default">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                            </button>
                            <button type="button" @click="moveMetaRow(idx, 1)" :disabled="idx === form.customMeta.length - 1" title="Move Down" class="p-1 rounded vault-text-muted hover:vault-text disabled:opacity-25 cursor-pointer disabled:cursor-default">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                            </button>
                            <button type="button" @click="removeMetaRow(idx)" title="Remove" class="text-rose-400 px-1.5 text-xs cursor-pointer">&times;</button>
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

    {{-- Quick Add Section Modal --}}
    <div
        x-show="sectionAddOpen"
        x-cloak
        @keydown.escape.window="sectionAddOpen = false"
        class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-4 bg-black/60 backdrop-blur-xs"
    >
        <div
            @click.outside="sectionAddOpen = false"
            style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom));"
            class="w-full max-w-md vault-surface border vault-border rounded-t-2xl md:rounded-2xl p-6 md:pb-6 space-y-4"
        >
            <div class="w-10 h-1 rounded-full bg-zinc-600/50 mx-auto md:hidden"></div>
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold vault-text">New Section in {{ $space->name }}</h2>
                <button type="button" @click="sectionAddOpen = false" class="vault-text-secondary hover:vault-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center -mr-2">&times;</button>
            </div>

            <form action="{{ route('spaces.sections.store', $space) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1">Section Name</label>
                    <input type="text" name="label" required placeholder="e.g. Marketing, Finance, Legal..." class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1">Default Metadata Fields (optional, comma-separated)</label>
                    <input type="text" name="fields" placeholder="e.g. domain, status, owner" class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="sectionAddOpen = false" class="px-4 py-2 rounded-xl text-xs font-medium vault-text-secondary hover:vault-text cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer">Create Section</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Rename Section Modal --}}
    <div
        x-show="sectionEditOpen"
        x-cloak
        @keydown.escape.window="sectionEditOpen = false"
        class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-4 bg-black/60 backdrop-blur-xs"
    >
        <div
            @click.outside="sectionEditOpen = false"
            style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom));"
            class="w-full max-w-md vault-surface border vault-border rounded-t-2xl md:rounded-2xl p-6 md:pb-6 space-y-4"
        >
            <div class="w-10 h-1 rounded-full bg-zinc-600/50 mx-auto md:hidden"></div>
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold vault-text">Edit Section</h2>
                <button type="button" @click="sectionEditOpen = false" class="vault-text-secondary hover:vault-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center -mr-2">&times;</button>
            </div>

            <form :action="sectionEditAction" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1">Section Name</label>
                    <input type="text" name="label" x-model="sectionEditLabel" required class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                </div>

                <div class="flex items-center justify-between gap-2 pt-2">
                    <button
                        type="button"
                        @click="sectionEditOpen = false; sectionDeleteOpen = true"
                        class="px-3 py-2 rounded-xl text-xs font-medium text-rose-400 hover:bg-rose-500/10 transition cursor-pointer"
                    >
                        Delete Section
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="sectionEditOpen = false" class="px-4 py-2 rounded-xl text-xs font-medium vault-text-secondary hover:vault-text cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer">Save Name</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Custom Delete Section Confirmation Modal --}}
    <div
        x-show="sectionDeleteOpen"
        x-cloak
        @keydown.escape.window="sectionDeleteOpen = false"
        class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-4 bg-black/60 backdrop-blur-xs"
    >
        <div
            @click.outside="sectionDeleteOpen = false"
            class="vault-surface border vault-border rounded-t-2xl md:rounded-2xl w-full md:max-w-sm p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] md:pb-5 shadow-2xl space-y-4"
        >
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm font-semibold vault-text">Delete Section?</h3>
                    <p class="text-xs vault-text-secondary mt-1 leading-relaxed">
                        Are you sure you want to remove the <span class="font-semibold vault-text" x-text="sectionEditLabel"></span> section from {{ $space->name }}?
                    </p>
                </div>
            </div>

            <form method="POST" :action="sectionEditDeleteAction" x-data="{ submitting: false }" @submit="submitting = true" class="flex items-center justify-end gap-2 pt-1">
                @csrf
                @method('DELETE')
                <button type="button" @click="sectionDeleteOpen = false" :disabled="submitting" class="px-4 py-2 rounded-xl text-xs font-medium vault-text-secondary hover:vault-text cursor-pointer disabled:opacity-50">Cancel</button>
                <button type="submit" :disabled="submitting" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-rose-500/90 hover:bg-rose-500 text-white cursor-pointer disabled:opacity-60">
                    <span x-show="!submitting">Delete</span>
                    <span x-show="submitting" x-cloak>Deleting...</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Custom Delete Entry Confirmation Modal --}}
    <div
        x-show="deleteEntryOpen"
        x-cloak
        @keydown.escape.window="deleteEntryOpen = false"
        class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-4 bg-black/60 backdrop-blur-xs"
    >
        <div
            @click.outside="deleteEntryOpen = false"
            class="vault-surface border vault-border rounded-t-2xl md:rounded-2xl w-full md:max-w-sm p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] md:pb-5 shadow-2xl space-y-4"
        >
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm font-semibold vault-text">Delete Entry?</h3>
                    <p class="text-xs vault-text-secondary mt-1 leading-relaxed">
                        Are you sure you want to delete <span class="font-semibold vault-text" x-text="deleteEntryTitle"></span>? This action cannot be undone.
                    </p>
                </div>
            </div>

            <form method="POST" :action="deleteEntryUrl" x-data="{ submitting: false }" @submit="submitting = true" class="flex items-center justify-end gap-2 pt-1">
                @csrf
                @method('DELETE')
                <button type="button" @click="deleteEntryOpen = false" :disabled="submitting" class="px-4 py-2 rounded-xl text-xs font-medium vault-text-secondary hover:vault-text cursor-pointer disabled:opacity-50">Cancel</button>
                <button type="submit" :disabled="submitting" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-rose-500/90 hover:bg-rose-500 text-white cursor-pointer disabled:opacity-60">
                    <span x-show="!submitting">Delete</span>
                    <span x-show="submitting" x-cloak>Deleting...</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
