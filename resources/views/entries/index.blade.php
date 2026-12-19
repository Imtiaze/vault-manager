@extends('layouts.app')

@section('title', 'Entries — ' . $space->name)

@section('content')
@include('partials.space-header')

<div x-data="entryModal()" class="space-y-6">
    {{-- Filter Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('spaces.entries.index', $space) }}"
                class="px-3 py-1.5 rounded-lg text-xs font-medium border transition {{ !$type ? 'bg-zinc-100 text-zinc-950 border-zinc-100' : 'bg-[#111114] text-zinc-400 border-[#27272A] hover:text-white' }}"
            >
                All
            </a>
            @foreach (\App\Enums\EntryType::cases() as $entryType)
                <a
                    href="{{ route('spaces.entries.index', [$space, 'type' => $entryType->value]) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium border transition {{ $type === $entryType->value ? 'bg-zinc-100 text-zinc-950 border-zinc-100' : 'bg-[#111114] text-zinc-400 border-[#27272A] hover:text-white' }}"
                >
                    {{ $entryType->label() }}
                </a>
            @endforeach
        </div>

        <button
            @click="openCreate('{{ route('spaces.entries.store', $space) }}', '{{ $type ?: 'project' }}')"
            type="button"
            class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-zinc-100 text-zinc-950 hover:bg-white transition cursor-pointer shrink-0"
        >
            + New Entry
        </button>
    </div>

    {{-- Entries List --}}
    @if ($entries->isEmpty())
        <div class="bg-[#111114] border border-[#27272A] rounded-xl p-8 text-center text-sm text-zinc-500">
            No entries found in this space.
        </div>
    @else
        <div class="space-y-4">
            @foreach ($entries as $entry)
                @php
                    $meta = $entry->metadata ?? [];
                    $progress = isset($meta['progress']) ? (int) $meta['progress'] : null;
                @endphp
                <div
                    style="--space-color: {{ $space->color_code }}"
                    class="bg-[#111114] border border-[#27272A] rounded-xl p-5 space-y-4"
                >
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h3 class="text-base font-semibold text-white">{{ $entry->title }}</h3>
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-medium space-badge">
                                    {{ $entry->type->label() }}
                                </span>
                                @if (!empty($meta['platform']))
                                    <span class="px-2 py-0.5 rounded-md text-[11px] bg-zinc-800 text-zinc-300 border border-zinc-700">
                                        {{ $meta['platform'] }}
                                    </span>
                                @endif
                                @if (!empty($meta['category']))
                                    <span class="px-2 py-0.5 rounded-md text-[11px] bg-zinc-900 text-zinc-400 border border-zinc-800">
                                        {{ $meta['category'] }}
                                    </span>
                                @endif
                            </div>

                            @if ($entry->url)
                                <a href="{{ $entry->url }}" target="_blank" rel="noopener noreferrer" class="inline-block text-xs text-indigo-400 hover:underline break-all">
                                    {{ $entry->url }}
                                </a>
                            @endif

                            @if ($entry->notes)
                                <p class="text-xs text-zinc-400 pt-1 whitespace-pre-line">{{ $entry->notes }}</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 shrink-0 text-xs">
                            <button
                                @click="openEdit('{{ route('spaces.entries.update', [$space, $entry]) }}', @js($entry))"
                                type="button"
                                class="px-2.5 py-1 rounded-lg bg-zinc-800 text-zinc-200 hover:bg-zinc-700 transition cursor-pointer"
                            >
                                Edit
                            </button>
                            <form method="POST" action="{{ route('spaces.entries.destroy', [$space, $entry]) }}" onsubmit="return confirm('Delete this entry?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded-lg text-rose-400 hover:bg-rose-950/50 transition cursor-pointer">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Course Progress Bar --}}
                    @if ($entry->type === \App\Enums\EntryType::Course && $progress !== null)
                        <div class="bg-[#09090B] border border-[#27272A] rounded-lg p-3 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-zinc-400">Course Progress</span>
                                <span class="font-semibold text-white">{{ $progress }}%</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-zinc-800 overflow-hidden">
                                <div class="h-full rounded-full transition-all" style="width: {{ min(100, max(0, $progress)) }}%; background-color: {{ $space->color_code }}"></div>
                            </div>
                            @if (!empty($meta['syllabus']))
                                <p class="text-[11px] text-zinc-400 pt-1">Syllabus: {{ $meta['syllabus'] }}</p>
                            @endif
                        </div>
                    @endif

                    {{-- Other Metadata Badges --}}
                    @php
                        $extraMeta = collect($meta)->except(['platform', 'category', 'syllabus', 'progress']);
                    @endphp
                    @if ($extraMeta->isNotEmpty())
                        <div class="flex flex-wrap gap-2">
                            @foreach ($extraMeta as $mKey => $mVal)
                                <div class="px-2.5 py-1 rounded-lg bg-[#09090B] border border-[#27272A] text-xs">
                                    <span class="text-zinc-500">{{ $mKey }}:</span>
                                    <span class="text-zinc-200">{{ is_array($mVal) ? json_encode($mVal) : $mVal }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- Entry Attachments --}}
                    @include('partials.attachments', [
                        'attachableType' => 'entry',
                        'attachableId' => $entry->id,
                        'attachments' => $entry->attachments,
                        'title' => 'Entry Files',
                    ])
                </div>
            @endforeach
        </div>
    @endif

    {{-- Create/Edit Entry Modal --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-xs overflow-y-auto">
        <div @click.outside="open = false" class="w-full max-w-lg bg-[#111114] border border-[#27272A] rounded-2xl p-6 space-y-4 my-8">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-white" x-text="isEdit ? 'Edit Entry' : 'New Entry'"></h2>
                <button @click="open = false" class="text-zinc-400 hover:text-white cursor-pointer">&times;</button>
            </div>

            <form :action="actionUrl" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-zinc-300 mb-1">Title</label>
                        <input type="text" name="title" x-model="form.title" required class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-300 mb-1">Type</label>
                        <select name="type" x-model="form.type" class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white">
                            @foreach (\App\Enums\EntryType::cases() as $entryType)
                                <option value="{{ $entryType->value }}">{{ $entryType->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-zinc-300 mb-1">URL (optional)</label>
                    <input type="url" name="url" x-model="form.url" placeholder="https://..." class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white">
                </div>

                {{-- Course-specific Metadata --}}
                <template x-if="form.type === 'course'">
                    <div class="p-3.5 rounded-xl bg-[#09090B] border border-[#27272A] space-y-3">
                        <div class="text-xs font-semibold text-zinc-300">Course Details</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] text-zinc-400 mb-1">Platform</label>
                                <input type="text" name="metadata[platform]" x-model="form.course.platform" placeholder="Udemy, Laracasts..." class="w-full px-2.5 py-1.5 rounded-lg bg-[#111114] border border-[#27272A] text-xs text-white">
                            </div>
                            <div>
                                <label class="block text-[11px] text-zinc-400 mb-1">Category</label>
                                <input type="text" name="metadata[category]" x-model="form.course.category" placeholder="Backend, Design..." class="w-full px-2.5 py-1.5 rounded-lg bg-[#111114] border border-[#27272A] text-xs text-white">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] text-zinc-400 mb-1">Syllabus / Topics</label>
                            <input type="text" name="metadata[syllabus]" x-model="form.course.syllabus" class="w-full px-2.5 py-1.5 rounded-lg bg-[#111114] border border-[#27272A] text-xs text-white">
                        </div>
                        <div>
                            <div class="flex justify-between text-[11px] text-zinc-400 mb-1">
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
                        <span class="text-xs font-medium text-zinc-300">Custom Metadata Fields</span>
                        <button type="button" @click="addMetaRow()" class="text-xs text-indigo-400 hover:text-indigo-300 cursor-pointer">+ Add field</button>
                    </div>
                    <template x-for="(row, idx) in form.customMeta" :key="idx">
                        <div class="flex items-center gap-2">
                            <input type="text" x-model="row.key" placeholder="Key" class="w-1/3 px-2.5 py-1.5 rounded-lg bg-[#09090B] border border-[#27272A] text-xs text-white">
                            <input type="text" :name="row.key ? `metadata[${row.key}]` : ''" x-model="row.value" placeholder="Value" class="flex-1 px-2.5 py-1.5 rounded-lg bg-[#09090B] border border-[#27272A] text-xs text-white">
                            <button type="button" @click="removeMetaRow(idx)" class="text-rose-400 px-2 text-xs cursor-pointer">&times;</button>
                        </div>
                    </template>
                </div>

                <div>
                    <label class="block text-xs font-medium text-zinc-300 mb-1">Notes</label>
                    <textarea name="notes" x-model="form.notes" rows="3" class="w-full px-3 py-2 rounded-xl bg-[#09090B] border border-[#27272A] text-sm text-white"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="open = false" class="px-4 py-2 rounded-xl text-xs font-medium text-zinc-300 bg-zinc-800 hover:bg-zinc-700 cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-zinc-100 text-zinc-950 hover:bg-white cursor-pointer">Save Entry</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
