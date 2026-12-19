@props([
    'attachableType',
    'attachableId',
    'attachments' => collect(),
    'title' => 'Attachments',
])

<div
    x-data="{
        previewOpen: false,
        previewUrl: '',
        previewDownloadUrl: '',
        previewName: '',
        previewType: 'other',
        editOpen: false,
        editUrl: '',
        editForm: { original_name: '', category: '' },
        openPreview(viewUrl, downloadUrl, name, mime) {
            this.previewUrl = viewUrl;
            this.previewDownloadUrl = downloadUrl;
            this.previewName = name;
            if ((mime || '').startsWith('image/')) {
                this.previewType = 'image';
            } else if (mime === 'application/pdf') {
                this.previewType = 'pdf';
            } else {
                this.previewType = 'other';
            }
            this.previewOpen = true;
        },
        openEdit(updateUrl, att) {
            this.editUrl = updateUrl;
            this.editForm = {
                original_name: att.original_name ?? '',
                category: att.category ?? '',
            };
            this.editOpen = true;
        }
    }"
    class="vault-surface border vault-border rounded-xl p-4 sm:p-5 space-y-4"
>
    <div class="flex items-center justify-between">
        <h3 class="text-sm font-semibold vault-text">{{ $title }} ({{ $attachments->count() }})</h3>
    </div>

    {{-- Upload Form --}}
    <form
        method="POST"
        action="{{ route('attachments.store') }}"
        enctype="multipart/form-data"
        class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5"
    >
        @csrf
        <input type="hidden" name="attachable_type" value="{{ $attachableType }}">
        <input type="hidden" name="attachable_id" value="{{ $attachableId }}">

        <input
            type="file"
            name="file"
            required
            class="flex-1 text-xs vault-text-secondary file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-(--border-btn) file:text-xs file:font-medium file:bg-(--bg-btn) file:text-(--text-primary) hover:file:bg-(--bg-btn-hover) vault-input rounded-lg p-1"
        >

        <div class="sm:w-44">
            <x-select
                name="category"
                placeholder="Category (optional)"
                :options="[
                    'certificate' => 'Certificate',
                    'nid' => 'NID / ID',
                    'pdf' => 'PDF Document',
                    'assignment' => 'Assignment',
                    'other' => 'Other',
                ]"
            />
        </div>

        <button
            type="submit"
            class="px-3.5 py-2 rounded-lg text-xs font-medium vault-btn cursor-pointer shrink-0"
        >
            Upload
        </button>
    </form>

    {{-- Attachment List --}}
    @if ($attachments->isEmpty())
        <p class="text-xs vault-text-muted">No files attached yet.</p>
    @else
        <div class="vault-divide border vault-border rounded-lg vault-inner">
            @foreach ($attachments as $attachment)
                @php
                    $isPreviewable = str_starts_with((string) $attachment->mime_type, 'image/')
                        || $attachment->mime_type === 'application/pdf';
                @endphp
                <div class="px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div class="min-w-0 flex items-center gap-2.5">
                        <span class="text-xs font-medium vault-text truncate">{{ $attachment->original_name }}</span>
                        @if ($attachment->category)
                            <span class="px-2 py-0.5 text-[10px] uppercase tracking-wider rounded vault-surface vault-text-secondary border vault-border shrink-0">
                                {{ $attachment->category }}
                            </span>
                        @endif
                        <span class="text-[11px] vault-text-muted shrink-0">{{ number_format($attachment->size / 1024, 1) }} KB</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                        @if ($isPreviewable)
                            <button
                                type="button"
                                @click="openPreview('{{ route('attachments.view', $attachment) }}', '{{ route('attachments.download', $attachment) }}', @js($attachment->original_name), @js($attachment->mime_type))"
                                class="px-2.5 py-1 rounded text-xs font-medium vault-btn cursor-pointer"
                            >
                                View
                            </button>
                        @else
                            <a
                                href="{{ route('attachments.view', $attachment) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="px-2.5 py-1 rounded text-xs font-medium vault-btn"
                            >
                                View
                            </a>
                        @endif

                        <button
                            type="button"
                            @click="openEdit('{{ route('attachments.update', $attachment) }}', @js($attachment))"
                            class="px-2.5 py-1 rounded text-xs font-medium vault-btn cursor-pointer"
                        >
                            Edit
                        </button>

                        <a
                            href="{{ route('attachments.download', $attachment) }}"
                            class="px-2.5 py-1 rounded text-xs font-medium vault-btn"
                        >
                            Download
                        </a>

                        <form method="POST" action="{{ route('attachments.destroy', $attachment) }}" onsubmit="return confirm('Delete this attachment?')">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="px-2.5 py-1 rounded text-xs font-medium text-rose-400 hover:text-rose-300 hover:bg-rose-500/10 transition cursor-pointer"
                            >
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Inline File Preview Modal (Images & PDFs) --}}
    <div x-show="previewOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6 bg-black/75 backdrop-blur-xs">
        <div @click.outside="previewOpen = false" class="w-full max-w-4xl vault-surface border vault-border rounded-2xl overflow-hidden flex flex-col max-h-[90dvh]">
            <div class="px-4 py-3 border-b vault-border flex items-center justify-between gap-3">
                <span class="text-sm font-semibold vault-text truncate" x-text="previewName"></span>
                <div class="flex items-center gap-2 shrink-0">
                    <a :href="previewUrl" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 rounded-lg vault-btn text-xs">Open Tab &#8599;</a>
                    <a :href="previewDownloadUrl" class="px-2.5 py-1 rounded-lg vault-btn text-xs">Download</a>
                    <button type="button" @click="previewOpen = false" class="px-2.5 py-1 rounded-lg vault-text-secondary hover:vault-text text-base cursor-pointer">&times;</button>
                </div>
            </div>
            <div class="flex-1 overflow-auto p-4 flex items-center justify-center vault-canvas min-h-[300px]">
                <template x-if="previewType === 'image'">
                    <img :src="previewUrl" :alt="previewName" class="max-w-full max-h-[75dvh] rounded-lg object-contain">
                </template>
                <template x-if="previewType === 'pdf'">
                    <iframe :src="previewUrl" class="w-full h-[75dvh] rounded-lg border vault-border bg-white"></iframe>
                </template>
            </div>
        </div>
    </div>

    {{-- Edit Attachment Modal (Rename / Change Category) --}}
    <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-4 bg-black/60 backdrop-blur-xs">
        <div
            @click.outside="editOpen = false"
            style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom));"
            class="w-full max-w-md vault-surface border vault-border rounded-t-2xl md:rounded-2xl p-6 md:pb-6 space-y-4"
        >
            <div class="w-10 h-1 rounded-full bg-zinc-600/50 mx-auto md:hidden"></div>
            <div class="flex items-center justify-between">
                <h4 class="text-base font-semibold vault-text">Edit Attachment</h4>
                <button type="button" @click="editOpen = false" class="vault-text-secondary hover:vault-text cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center -mr-2">&times;</button>
            </div>

            <form :action="editUrl" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1">File Name</label>
                    <input type="text" name="original_name" x-model="editForm.original_name" required class="w-full px-3 py-2 rounded-xl vault-input text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium vault-text-secondary mb-1">Category</label>
                    <x-select
                        name="category"
                        x-model="editForm.category"
                        placeholder="Category (optional)"
                        :options="[
                            'certificate' => 'Certificate',
                            'nid' => 'NID / ID',
                            'pdf' => 'PDF Document',
                            'assignment' => 'Assignment',
                            'other' => 'Other',
                        ]"
                    />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editOpen = false" class="px-4 py-2 rounded-xl text-xs font-medium vault-text-secondary hover:vault-text cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold vault-btn cursor-pointer">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
