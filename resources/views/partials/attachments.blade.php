@props([
    'attachableType',
    'attachableId',
    'attachments' => collect(),
    'title' => 'Attachments',
])

<div class="vault-surface border vault-border rounded-xl p-4 sm:p-5 space-y-4">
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

        <select
            name="category"
            class="vault-input rounded-lg px-3 py-2 text-xs"
        >
            <option value="">Category (optional)</option>
            <option value="certificate">Certificate</option>
            <option value="nid">NID / ID</option>
            <option value="pdf">PDF Document</option>
            <option value="assignment">Assignment</option>
            <option value="other">Other</option>
        </select>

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
        <div class="divide-y vault-border border vault-border rounded-lg vault-inner">
            @foreach ($attachments as $attachment)
                <div class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                    <div class="min-w-0 flex items-center gap-2.5">
                        <span class="text-xs font-medium vault-text truncate">{{ $attachment->original_name }}</span>
                        @if ($attachment->category)
                            <span class="px-2 py-0.5 text-[10px] uppercase tracking-wider rounded vault-surface vault-text-secondary border vault-border shrink-0">
                                {{ $attachment->category }}
                            </span>
                        @endif
                        <span class="text-[11px] vault-text-muted shrink-0">{{ number_format($attachment->size / 1024, 1) }} KB</span>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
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
</div>
