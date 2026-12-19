@extends('layouts.app')

@section('title', 'Manage Spaces — Vault Manage')
@section('page_title', 'Manage Spaces')

@section('content')
<div
    x-data="{
        modalOpen: false,
        isEdit: false,
        actionUrl: '{{ route('spaces.store') }}',
        form: { name: '', slug: '', color_code: '#6366F1', icon: '', description: '' },
        openCreate() {
            this.isEdit = false;
            this.actionUrl = '{{ route('spaces.store') }}';
            this.form = { name: '', slug: '', color_code: '#6366F1', icon: '', description: '' };
            this.modalOpen = true;
        },
        openEdit(url, space) {
            this.isEdit = true;
            this.actionUrl = url;
            this.form = {
                name: space.name ?? '',
                slug: space.slug ?? '',
                color_code: space.color_code ?? '#6366F1',
                icon: space.icon ?? '',
                description: space.description ?? '',
            };
            this.modalOpen = true;
        }
    }"
    class="space-y-6"
>
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold vault-text">Manage Spaces</h1>
            <p class="text-xs vault-text-secondary mt-0.5">Create, color-code, or archive your personal and business spaces.</p>
        </div>
        <button
            @click="openCreate()"
            type="button"
            class="px-3.5 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer"
        >
            + New Space
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach ($spaces as $item)
            <div
                style="--space-color: {{ $item->color_code }}"
                class="vault-surface border vault-border rounded-xl p-5 space-accent-top flex flex-col justify-between gap-4"
            >
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-3 h-3 rounded-full shrink-0 opacity-85" style="background-color: {{ $item->color_code }}"></span>
                            <a href="{{ route('spaces.show', $item) }}" class="text-base font-semibold vault-text hover:underline truncate">
                                {{ $item->name }}
                            </a>
                        </div>
                        <span class="text-[11px] font-mono vault-text-muted">{{ $item->color_code }}</span>
                    </div>
                    <p class="mt-2 text-xs vault-text-secondary">{{ $item->description ?: 'No description.' }}</p>
                </div>

                <div class="pt-3 border-t vault-border flex items-center justify-between gap-2 text-xs">
                    <div class="vault-text-muted">
                        {{ $item->entries_count }} entries &middot; {{ $item->credentials_count }} credentials &middot; {{ $item->partners_count }} partners
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            @click="openEdit('{{ route('spaces.update', $item) }}', @js($item))"
                            type="button"
                            class="px-2.5 py-1 rounded-lg vault-btn cursor-pointer"
                        >
                            Edit
                        </button>
                        <form method="POST" action="{{ route('spaces.toggle-active', $item) }}">
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                class="px-2.5 py-1 rounded-lg border vault-border vault-text-secondary hover:vault-text transition cursor-pointer"
                            >
                                {{ $item->is_active ? 'Archive' : 'Activate' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('spaces.destroy', $item) }}" onsubmit="return confirm('Soft-delete this space?')">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="px-2.5 py-1 rounded-lg text-rose-400 hover:bg-rose-500/10 transition cursor-pointer"
                            >
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Create/Edit Modal (Bottom sheet on mobile, centered on md+) --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-4 bg-black/60 backdrop-blur-xs">
        <div
            @click.outside="modalOpen = false"
            style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom));"
            class="w-full max-w-lg vault-surface border vault-border rounded-t-2xl md:rounded-2xl p-6 md:pb-6 space-y-4 max-h-[90dvh] overflow-y-auto"
        >
            <div class="w-10 h-1 rounded-full bg-zinc-600/50 mx-auto md:hidden"></div>
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold vault-text" x-text="isEdit ? 'Edit Space' : 'Create Space'"></h2>
                <button @click="modalOpen = false" class="vault-text-secondary hover:vault-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center -mr-2">&times;</button>
            </div>

            <form :action="actionUrl" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Name</label>
                        <input type="text" name="name" x-model="form.name" required class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Slug (optional)</label>
                        <input type="text" name="slug" x-model="form.slug" class="w-full px-3 py-2 rounded-xl vault-input text-sm font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Color Code</label>
                        <div class="flex items-center gap-2">
                            <input type="color" x-model="form.color_code" class="h-9 w-12 rounded vault-input cursor-pointer">
                            <input type="text" name="color_code" x-model="form.color_code" required pattern="^#[0-9A-Fa-f]{6}$" class="flex-1 px-3 py-2 rounded-xl vault-input text-sm font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium vault-text-secondary mb-1">Icon (optional)</label>
                        <input type="text" name="icon" x-model="form.icon" placeholder="briefcase" class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1">Description</label>
                    <textarea name="description" x-model="form.description" rows="3" class="w-full px-3 py-2 rounded-xl vault-input text-sm"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl text-xs font-medium vault-text-secondary hover:vault-text cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer">Save Space</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
