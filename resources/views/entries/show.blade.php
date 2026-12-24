@extends('layouts.app')

@section('title', $entry->title . ' — ' . $space->name)

@section('content')
@include('partials.space-header')

<div
    x-data="{
        sectionModalOpen: false,
        sectionIsEdit: false,
        dragFieldIdx: null,
        dragOverFieldIdx: null,
        deleteNodeModalOpen: false,
        deleteNodeActionUrl: '',
        deleteNodeTitle: '',
        openNodeDelete(url, title) {
            this.deleteNodeActionUrl = url;
            this.deleteNodeTitle = title;
            this.deleteNodeModalOpen = true;
        },
        sectionActionUrl: '{{ route('spaces.entries.sections.store', [$space, $entry]) }}',
        sectionForm: {
            parent_id: 'root',
            title: '',
            description: '',
            fields: [{ key: '', value: '', is_secret: false }]
        },
        openSectionCreate(preset = 'blank') {
            this.sectionIsEdit = false;
            this.sectionActionUrl = '{{ route('spaces.entries.sections.store', [$space, $entry]) }}';
            const presets = {
                blank: { parent_id: 'root', title: '', description: '', fields: [{ key: '', value: '', is_secret: false }] },
                client: {
                    parent_id: 'root',
                    title: 'Client Details',
                    description: 'Primary client contact and address information.',
                    fields: [
                        { key: 'Name', value: '', is_secret: false },
                        { key: 'Phone', value: '', is_secret: false },
                        { key: 'Address', value: '', is_secret: false },
                    ]
                },
                links: {
                    parent_id: 'root',
                    title: 'GitHub & Task Management',
                    description: 'Repository and project task tracking links.',
                    fields: [
                        { key: 'GitHub Repo', value: '', is_secret: false },
                        { key: 'Task Tool', value: '', is_secret: false },
                        { key: 'Task Board URL', value: '', is_secret: false },
                    ]
                },
                cpanel: {
                    parent_id: 'root',
                    title: 'cPanel & Database',
                    description: 'Server hosting panel and production database credentials.',
                    fields: [
                        { key: 'cPanel URL', value: '', is_secret: false },
                        { key: 'Username', value: '', is_secret: true },
                        { key: 'Password', value: '', is_secret: true },
                        { key: 'DB Name', value: '', is_secret: false },
                        { key: 'DB User', value: '', is_secret: true },
                        { key: 'DB Pass', value: '', is_secret: true },
                    ]
                },
                sms: {
                    parent_id: 'root',
                    title: 'SMS Gateway',
                    description: 'SMS provider configuration and API credentials.',
                    fields: [
                        { key: 'Provider', value: '', is_secret: false },
                        { key: 'API URL', value: '', is_secret: false },
                        { key: 'Sender ID', value: '', is_secret: false },
                        { key: 'API Key', value: '', is_secret: true },
                    ]
                },
                payment: {
                    parent_id: 'root',
                    title: 'Payment Gateway',
                    description: 'Payment merchant account and API keys.',
                    fields: [
                        { key: 'Gateway Name', value: '', is_secret: false },
                        { key: 'Merchant / Store ID', value: '', is_secret: false },
                        { key: 'App Key / Secret', value: '', is_secret: true },
                    ]
                }
            };
            this.sectionForm = JSON.parse(JSON.stringify(presets[preset] || presets.blank));
            this.sectionModalOpen = true;
        },
        openSectionEdit(url, sec) {
            this.sectionIsEdit = true;
            this.sectionActionUrl = url;
            this.sectionForm = {
                parent_id: sec.parent_id ?? 'root',
                title: sec.title ?? '',
                description: sec.description ?? '',
                fields: (sec.fields && sec.fields.length)
                    ? sec.fields.map(f => ({ key: f.key ?? '', value: f.is_secret ? '' : (f.value ?? ''), is_secret: !!f.is_secret }))
                    : [{ key: '', value: '', is_secret: false }]
            };
            this.sectionModalOpen = true;
        },
        addSectionField() {
            this.sectionForm.fields.push({ key: '', value: '', is_secret: false });
        },
        moveSectionField(i, dir) {
            const target = i + dir;
            if (target < 0 || target >= this.sectionForm.fields.length) return;
            const items = [...this.sectionForm.fields];
            [items[i], items[target]] = [items[target], items[i]];
            this.sectionForm.fields = items;
        },
        startSectionFieldDrag(i, event) {
            this.dragFieldIdx = i;
            if (event?.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', String(i));
            }
        },
        dropSectionField(targetIndex) {
            const from = this.dragFieldIdx;
            this.dragFieldIdx = null;
            this.dragOverFieldIdx = null;
            if (from === null || from === targetIndex) return;
            const items = [...this.sectionForm.fields];
            const [moved] = items.splice(from, 1);
            items.splice(targetIndex, 0, moved);
            this.sectionForm.fields = items;
        },
        removeSectionField(i) {
            this.sectionForm.fields.splice(i, 1);
        }
    }"
    class="space-y-3"
>
    {{-- Back link --}}
    <div class="flex items-center justify-between gap-2">
        <a href="{{ route('spaces.entries.index', $space) }}" class="inline-flex items-center gap-1.5 text-xs vault-text-secondary hover:vault-text transition">
            &larr; Back to {{ $space->name }} Entries
        </a>
    </div>

    {{-- Root Node Box (Tree Root) --}}
    @php
        $meta = $entry->metadata ?? [];
        $progress = isset($meta['progress']) ? (int) $meta['progress'] : null;
        $extraMeta = collect($meta)->except(['platform', 'category', 'syllabus', 'progress']);
        $customSections = $entry->publicSections();
    @endphp
    <div style="--space-color: {{ $space->color_code }}" class="vault-surface border vault-border rounded-xl px-4 py-3 space-accent-top">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="flex items-center gap-2 flex-wrap min-w-0">
                <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $space->color_code }}"></span>
                <h2 class="text-base font-semibold vault-text truncate">{{ $entry->title }}</h2>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-medium space-badge">
                    {{ $entry->typeLabel($space) }}
                </span>
                @if ($entry->url)
                    <a href="{{ $entry->url }}" target="_blank" rel="noopener noreferrer" class="text-[11px] text-indigo-400 hover:underline truncate max-w-xs">
                        {{ $entry->url }} &#8599;
                    </a>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                <button @click="openSectionCreate('blank')" type="button" class="px-2.5 py-1 rounded-lg text-xs font-semibold vault-btn cursor-pointer">+ Add Object</button>
            </div>
        </div>
    </div>

    {{-- Visual Mind-Map / Org-Chart Tree View --}}
    @php
        $nodePalette = ['#6366F1', '#EC4899', '#06B6D4', '#10B981', '#F59E0B', '#8B5CF6', '#F43F5E', '#14B8A6'];
        $allMapNodes = collect();

        foreach ($customSections as $sIdx => $sec) {
            $allMapNodes->push([
                'id' => $sec['id'],
                'parent_id' => $sec['parent_id'] ?? 'root',
                'title' => $sec['title'],
                'description' => $sec['description'] ?? '',
                'color' => $nodePalette[$sIdx % count($nodePalette)],
                'fields' => $sec['fields'],
                'has_secrets' => $sec['has_secrets'],
                'reveal_url' => route('entries.sections.reveal', [$entry, $sec['id']]),
                'edit_url' => route('spaces.entries.sections.update', [$space, $entry, $sec['id']]),
                'raw_sec' => $sec,
                'is_custom' => true,
            ]);
        }

        // Organize nodes into hierarchical levels for top-down tree rendering
        $independentNodes = $allMapNodes->where('parent_id', 'none')->values();
        $chainedNodes = $allMapNodes->where('parent_id', '!=', 'none')->values();
        $levels = [];
        $assignedIds = ['root'];
        $remaining = $chainedNodes;

        for ($depth = 0; $depth < 5 && $remaining->isNotEmpty(); $depth++) {
            $currentLevel = $remaining->filter(fn ($n) => in_array($n['parent_id'], $assignedIds, true))->values();
            if ($currentLevel->isEmpty()) {
                $levels[] = $remaining;
                break;
            }
            $levels[] = $currentLevel;
            $assignedIds = array_merge($assignedIds, $currentLevel->pluck('id')->all());
            $remaining = $remaining->reject(fn ($n) => in_array($n['id'], $assignedIds, true))->values();
        }
    @endphp

    <div
        x-data="visualTreeMap({{ $entry->id }})"
        class="vault-surface overflow-auto"
        :class="isFullscreen ? 'fixed inset-0 z-[55] p-4 sm:p-6' : 'border vault-border rounded-xl p-2.5 sm:p-3 relative min-h-[75vh]'"
    >
        <div
            class="flex items-center gap-1.5"
            :class="isFullscreen ? 'fixed top-3 right-3 z-[56]' : 'absolute top-2 right-2 z-20'"
        >
            <button type="button" @click="resetLayout()" title="Reset Layout" class="px-2 py-0.5 rounded vault-btn text-[10px] cursor-pointer opacity-80 hover:opacity-100">Reset</button>
            <button
                type="button"
                @click="toggleFullscreen()"
                :title="isFullscreen ? 'Exit Full Screen (Esc / Back)' : 'Full Screen'"
                class="inline-flex items-center gap-1 px-2 py-0.5 rounded vault-btn text-[10px] cursor-pointer opacity-80 hover:opacity-100"
            >
                <svg x-show="!isFullscreen" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                </svg>
                <svg x-show="isFullscreen" x-cloak class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9V4m0 5H4m5 0L3 3m12 6h5m-5 0V4m0 5l6-6M9 15v5m0-5H4m5 0l-6 6m12-6h5m-5 0v5m0-5l6 6" />
                </svg>
                <span x-show="isFullscreen" x-cloak>Exit</span>
            </button>
        </div>
        <div x-ref="canvas" class="relative w-full min-h-[calc(75vh-1.5rem)] flex flex-col items-center gap-7 py-2">
            {{-- Dotted Curved SVG Bezier Connectors --}}
            <svg x-ref="svg" class="absolute top-0 left-0 pointer-events-none z-0" aria-hidden="true"></svg>

            {{-- Level 0: Root Project Node --}}
            <div
                data-node-id="root"
                style="--space-color: {{ $space->color_code }}"
                class="relative z-10 w-auto min-w-[170px] max-w-[240px] vault-inner border vault-border space-accent-top rounded-lg p-2 shadow-sm space-y-1 cursor-grab active:cursor-grabbing select-none"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-semibold vault-text truncate">{{ $entry->title }}</span>
                    <span class="px-1 py-0.5 rounded text-[9px] font-medium space-badge shrink-0">{{ $entry->typeLabel($space) }}</span>
                </div>
                @php
                    $nonEmptyMeta = $extraMeta->filter(fn ($v) => (is_array($v) ? !empty($v) : trim((string) $v) !== ''));
                @endphp
                @if ($entry->url || $nonEmptyMeta->isNotEmpty())
                    <div class="vault-divide border-t vault-border pt-1 text-[10px]">
                        @if ($entry->url)
                            <div class="flex items-center justify-between gap-2 py-0.5">
                                <a href="{{ $entry->url }}" target="_blank" rel="noopener noreferrer" class="text-indigo-400 hover:underline truncate">{{ $entry->url }}</a>
                                <button type="button" onclick="window.vaultCopy(@js($entry->url), 'URL')" title="Copy URL" class="p-0.5 rounded vault-text-muted hover:vault-text cursor-pointer shrink-0">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                                </button>
                            </div>
                        @endif
                        @foreach ($nonEmptyMeta->take(4) as $mk => $mv)
                            @php $mStr = is_array($mv) ? json_encode($mv) : (string) $mv; @endphp
                            <div class="flex items-center justify-between gap-2 py-0.5">
                                <div class="min-w-0 truncate">
                                    <span class="vault-text-muted">{{ str_replace('_', ' ', $mk) }}:</span>
                                    <span class="vault-text font-medium">{{ $mStr }}</span>
                                </div>
                                <button type="button" onclick="window.vaultCopy(@js($mStr), @js($mk))" title="Copy" class="p-0.5 rounded vault-text-muted hover:vault-text cursor-pointer shrink-0">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
                @if ($entry->notes)
                    <p class="text-[10px] vault-text-secondary border-t vault-border pt-1 line-clamp-2 leading-tight">{{ $entry->notes }}</p>
                @endif
            </div>

            {{-- Chained Tree Levels --}}
            @if (empty($levels) && $independentNodes->isEmpty())
                <div class="relative z-10 text-xs vault-text-muted py-4">
                    No nodes yet. Click <strong>+ Add Object</strong> above to build your visual tree.
                </div>
            @else
                @foreach ($levels as $levelNodes)
                    <div class="relative z-10 flex flex-wrap justify-center items-start gap-3 w-full">
                        @foreach ($levelNodes as $node)
                            <div
                                @if ($node['is_custom'])
                                    x-data="sectionCard('{{ $node['reveal_url'] }}')"
                                @endif
                                data-node-id="{{ $node['id'] }}"
                                data-parent-node="{{ $node['parent_id'] }}"
                                data-node-color="{{ $node['color'] }}"
                                class="w-auto min-w-[140px] max-w-[225px] vault-inner border vault-border rounded-lg p-2 shadow-sm flex flex-col justify-between gap-1 cursor-grab active:cursor-grabbing select-none"
                                style="border-top: 2px solid {{ $node['color'] }}"
                            >
                                {{-- Head Text + Icon Actions --}}
                                <div class="flex items-center justify-between gap-2">
                                    <h4 class="text-[11px] font-semibold vault-text truncate">{{ $node['title'] }}</h4>
                                    <div class="flex items-center gap-0.5 shrink-0">
                                        @if ($node['has_secrets'])
                                            <button type="button" @click="reveal()" :title="revealed ? 'Hide' : 'Reveal'" class="p-0.5 rounded hover:bg-white/10 cursor-pointer flex items-center gap-0.5" :class="revealed ? 'text-amber-300' : 'vault-text-muted hover:vault-text'">
                                                <svg x-show="!revealed" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                <span x-show="revealed" x-cloak class="text-[9px] font-mono" x-text="`${countdown}s`"></span>
                                            </button>
                                        @endif
                                        @if ($node['is_custom'])
                                            <button type="button" @click="openSectionEdit('{{ $node['edit_url'] }}', @js($node['raw_sec']))" title="Edit" class="p-0.5 rounded vault-text-muted hover:vault-text hover:bg-white/10 cursor-pointer">
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                            </button>
                                            <button type="button" @click="openNodeDelete('{{ route('spaces.entries.sections.destroy', [$space, $entry, $node['id']]) }}', @js($node['title']))" title="Delete" class="p-0.5 rounded text-rose-400 hover:text-rose-300 hover:bg-rose-500/10 cursor-pointer">
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                {{-- Middle: Ultra-Compact Key-Values + Copy Icon --}}
                                @if (!empty($node['fields']))
                                    <div class="vault-divide border-t vault-border pt-0.5 text-[10px]">
                                        @foreach ($node['fields'] as $fIdx => $field)
                                            @php
                                                $val = (string) ($field['value'] ?? '');
                                                $isSecret = (bool) ($field['is_secret'] ?? false);
                                            @endphp
                                            <div class="flex items-center justify-between gap-2 py-0.5">
                                                <div class="min-w-0 truncate">
                                                    <span class="vault-text-muted">{{ $field['key'] }}:</span>
                                                    @if ($isSecret)
                                                        <span class="font-mono vault-text" x-text="revealed ? (revealedValues[{{ $fIdx }}] || '—') : '{{ ($field['has_value'] ?? false) ? '••••••' : '—' }}'"></span>
                                                    @else
                                                        <span class="font-medium vault-text">{{ $val !== '' ? $val : '—' }}</span>
                                                    @endif
                                                </div>
                                                @if ($node['is_custom'])
                                                    <button type="button" @click="copyField({{ $fIdx }}, @js($val), @js($isSecret), @js($field['key']))" title="Copy {{ $field['key'] }}" class="p-0.5 rounded vault-text-muted hover:vault-text hover:bg-white/10 cursor-pointer shrink-0">
                                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                                                    </button>
                                                @else
                                                    <button type="button" onclick="window.vaultCopy(@js($val), @js($field['key']))" title="Copy {{ $field['key'] }}" class="p-0.5 rounded vault-text-muted hover:vault-text hover:bg-white/10 cursor-pointer shrink-0">
                                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                                                    </button>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Bottom: Paragraph Text --}}
                                @if (!empty($node['description']))
                                    <p class="text-[10px] vault-text-secondary border-t vault-border pt-1 leading-tight line-clamp-2">{{ $node['description'] }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endforeach

                {{-- Independent Nodes (No Parent Chain) --}}
                @if ($independentNodes->isNotEmpty())
                    <div class="relative z-10 w-full pt-2 border-t border-dashed vault-border space-y-2">
                        <div class="text-center text-[9px] uppercase tracking-wider vault-text-muted">Independent Objects</div>
                        <div class="flex flex-wrap justify-center items-start gap-3">
                            @foreach ($independentNodes as $node)
                                <div
                                    x-data="sectionCard('{{ $node['reveal_url'] }}')"
                                    data-node-id="{{ $node['id'] }}"
                                    class="w-auto min-w-[140px] max-w-[225px] vault-inner border vault-border rounded-lg p-2 shadow-sm flex flex-col justify-between gap-1 cursor-grab active:cursor-grabbing select-none"
                                    style="border-top: 2px solid {{ $node['color'] }}"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <h4 class="text-[11px] font-semibold vault-text truncate">{{ $node['title'] }}</h4>
                                        <div class="flex items-center gap-0.5 shrink-0">
                                            @if ($node['has_secrets'])
                                                <button type="button" @click="reveal()" :title="revealed ? 'Hide' : 'Reveal'" class="p-0.5 rounded hover:bg-white/10 cursor-pointer flex items-center gap-0.5" :class="revealed ? 'text-amber-300' : 'vault-text-muted hover:vault-text'">
                                                    <svg x-show="!revealed" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                    <span x-show="revealed" x-cloak class="text-[9px] font-mono" x-text="`${countdown}s`"></span>
                                                </button>
                                            @endif
                                            <button type="button" @click="openSectionEdit('{{ $node['edit_url'] }}', @js($node['raw_sec']))" title="Edit" class="p-0.5 rounded vault-text-muted hover:vault-text hover:bg-white/10 cursor-pointer">
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="vault-divide border-t vault-border pt-0.5 text-[10px]">
                                        @foreach ($node['fields'] as $fIdx => $field)
                                            @php
                                                $val = (string) ($field['value'] ?? '');
                                                $isSecret = (bool) ($field['is_secret'] ?? false);
                                            @endphp
                                            <div class="flex items-center justify-between gap-2 py-0.5">
                                                <div class="min-w-0 truncate">
                                                    <span class="vault-text-muted">{{ $field['key'] }}:</span>
                                                    @if ($isSecret)
                                                        <span class="font-mono vault-text" x-text="revealed ? (revealedValues[{{ $fIdx }}] || '—') : '{{ ($field['has_value'] ?? false) ? '••••••' : '—' }}'"></span>
                                                    @else
                                                        <span class="font-medium vault-text">{{ $val !== '' ? $val : '—' }}</span>
                                                    @endif
                                                </div>
                                                <button type="button" @click="copyField({{ $fIdx }}, @js($val), @js($isSecret), @js($field['key']))" title="Copy {{ $field['key'] }}" class="p-0.5 rounded vault-text-muted hover:vault-text hover:bg-white/10 cursor-pointer shrink-0">
                                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>

                                    @if (!empty($node['description']))
                                        <p class="text-[10px] vault-text-secondary border-t vault-border pt-1 leading-tight line-clamp-2">{{ $node['description'] }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </div>

    {{-- Project Files & Documents --}}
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


    {{-- Custom Object / Section Builder Modal --}}
    <div x-show="sectionModalOpen" x-cloak class="fixed inset-0 z-[60] flex items-end md:items-center justify-center p-0 md:p-4 bg-black/60 backdrop-blur-xs">
        <div
            @click.outside="sectionModalOpen = false"
            style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom));"
            class="w-full max-w-xl vault-surface border vault-border rounded-t-2xl md:rounded-2xl p-6 md:pb-6 space-y-4 max-h-[90dvh] overflow-y-auto"
        >
            <div class="w-10 h-1 rounded-full bg-zinc-600/50 mx-auto md:hidden"></div>
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold vault-text" x-text="sectionIsEdit ? 'Edit Object Block' : 'Add Object Block'"></h2>
                <button @click="sectionModalOpen = false" class="vault-text-secondary hover:vault-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center -mr-2">&times;</button>
            </div>

            <form :action="sectionActionUrl" method="POST" class="space-y-4">
                @csrf
                <template x-if="sectionIsEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Object / Section Title</label>
                        <input type="text" name="title" x-model="sectionForm.title" required placeholder="e.g. Client Details, cPanel, bKash Gateway..." class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Parent Node (Tree Chain)</label>
                        @php
                            $parentOptions = array_merge(
                                ['root' => 'Root: ' . $entry->title, 'none' => 'Independent (No Parent Chain)'],
                                collect($customSections)->mapWithKeys(fn ($s) => [$s['id'] => 'Child of: ' . $s['title']])->all()
                            );
                        @endphp
                        <x-select name="parent_id" x-model="sectionForm.parent_id" placeholder="" :options="$parentOptions" />
                    </div>
                </div>

                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium vault-text-secondary">Properties (Key / Value)</span>
                        <button type="button" @click="addSectionField()" class="text-xs text-indigo-400 hover:text-indigo-300 cursor-pointer">+ Add Property</button>
                    </div>

                    <template x-for="(field, idx) in sectionForm.fields" :key="idx">
                        <div
                            draggable="true"
                            @dragstart="startSectionFieldDrag(idx, $event)"
                            @dragover.prevent="dragOverFieldIdx = idx"
                            @drop.prevent="dropSectionField(idx)"
                            @dragend="dragFieldIdx = null; dragOverFieldIdx = null"
                            :class="dragOverFieldIdx === idx && dragFieldIdx !== idx ? 'ring-1 ring-indigo-400/60' : ''"
                            class="p-2.5 rounded-xl vault-inner border vault-border space-y-2 transition"
                        >
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                <span title="Drag to reorder" class="hidden sm:inline-flex vault-text-muted hover:vault-text cursor-grab active:cursor-grabbing shrink-0">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor"><path d="M7 4a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm6 0a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM7 8.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm6 0a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM7 13a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm6 0a1.5 1.5 0 110 3 1.5 1.5 0 010-3z"/></svg>
                                </span>
                                <input type="text" :name="`fields[${idx}][key]`" x-model="field.key" placeholder="Property Name (optional, e.g. Phone, API Key)" class="sm:w-2/5 px-2.5 py-1.5 rounded-lg vault-surface border vault-border text-xs vault-text">
                                <input :type="field.is_secret ? 'password' : 'text'" :name="`fields[${idx}][value]`" x-model="field.value" :placeholder="(sectionIsEdit && field.is_secret) ? 'Leave blank to keep existing secret' : 'Value'" class="flex-1 px-2.5 py-1.5 rounded-lg vault-surface border vault-border text-xs vault-text font-mono">
                            </div>
                            <div class="flex items-center justify-between text-[11px]">
                                <label class="inline-flex items-center gap-1.5 vault-text-secondary cursor-pointer select-none">
                                    <input type="checkbox" :name="`fields[${idx}][is_secret]`" value="1" x-model="field.is_secret" class="rounded text-indigo-500">
                                    <span>Encrypt &amp; Mask as Secret</span>
                                </label>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="moveSectionField(idx, -1)" :disabled="idx === 0" title="Move Up" class="inline-flex items-center gap-0.5 vault-text-muted hover:vault-text disabled:opacity-25 cursor-pointer disabled:cursor-default">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                    </button>
                                    <button type="button" @click="moveSectionField(idx, 1)" :disabled="idx === sectionForm.fields.length - 1" title="Move Down" class="inline-flex items-center gap-0.5 vault-text-muted hover:vault-text disabled:opacity-25 cursor-pointer disabled:cursor-default">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                    </button>
                                    <button type="button" @click="removeSectionField(idx)" class="text-rose-400 hover:underline cursor-pointer">Remove</button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1">Bottom Paragraph / Notes (optional)</label>
                    <textarea name="description" x-model="sectionForm.description" rows="2" placeholder="Short summary or instructions shown at the bottom of this node..." class="w-full px-3 py-2 rounded-xl vault-input text-sm"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="sectionModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-medium vault-text-secondary hover:vault-text cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer">Save Object</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Custom Delete Node Confirmation Modal --}}
    <div
        x-show="deleteNodeModalOpen"
        x-cloak
        @keydown.escape.window="deleteNodeModalOpen = false"
        class="fixed inset-0 z-[60] flex items-end md:items-center justify-center p-0 md:p-4 bg-black/60 backdrop-blur-xs"
    >
        <div
            @click.away="deleteNodeModalOpen = false"
            class="vault-surface border vault-border rounded-t-2xl md:rounded-2xl w-full md:max-w-sm p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] md:pb-5 shadow-2xl space-y-4"
        >
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm font-semibold vault-text">Delete Node?</h3>
                    <p class="text-xs vault-text-secondary mt-1 leading-relaxed">
                        Are you sure you want to remove <span class="font-semibold vault-text" x-text="deleteNodeTitle"></span>? This action cannot be undone.
                    </p>
                </div>
            </div>

            <form method="POST" :action="deleteNodeActionUrl" x-data="{ submitting: false }" @submit="submitting = true" class="flex items-center justify-end gap-2 pt-1">
                @csrf
                @method('DELETE')
                <button type="button" @click="deleteNodeModalOpen = false" :disabled="submitting" class="px-4 py-2 rounded-xl text-xs font-medium vault-text-secondary hover:vault-text cursor-pointer disabled:opacity-50">Cancel</button>
                <button type="submit" :disabled="submitting" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-rose-500/90 hover:bg-rose-500 text-white cursor-pointer disabled:opacity-60">
                    <span x-show="!submitting">Delete</span>
                    <span x-show="submitting" x-cloak>Deleting...</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
