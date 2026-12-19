@props([
    'attachableType',
    'attachableId',
    'attachments' => collect(),
    'title' => 'Attachments',
])

<div class="bg-[#111114] border border-[#27272A] rounded-xl p-4 sm:p-5 space-y-4">
    <div class="flex items-center justify-between">
        <h3 class="text-sm font-semibold text-zinc-200">{{ $title }} ({{ $attachments->count() }})</h3>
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
            class="flex-1 text-xs text-zinc-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-zinc-700 file:text-xs file:font-medium file:bg-zinc-800 file:text-zinc-200 hover:file:bg-zinc-700 bg-[#09090B] border border-[#27272A] rounded-lg p-1"
        >

        <select
            name="category"
            class="bg-[#09090B] border border-[#27272A] rounded-lg px-3 py-2 text-xs text-zinc-200 focus:outline-none focus:border-zinc-500"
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
            class="px-3.5 py-2 rounded-lg text-xs font-medium bg-zinc-100 text-zinc-900 hover:bg-white transition cursor-pointer shrink-0"
        >
            Upload
        </button>
    </form>

    {{-- Attachment List --}}
    @if ($attachments->isEmpty())
        <p class="text-xs text-zinc-500">No files attached yet.</p>
    @else
        <div class="divide-y divide-[#27272A] border border-[#27272A] rounded-lg bg-[#09090B]">
            @foreach ($attachments as $attachment)
                <div class="px-3.5 py-2.5 flex items-center justify-between gap-3">
                    <div class="min-w-0 flex items-center gap-2.5">
                        <span class="text-xs font-medium text-zinc-200 truncate">{{ $attachment->original_name }}</span>
                        @if ($attachment->category)
                            <span class="px-2 py-0.5 text-[10px] uppercase tracking-wider rounded bg-zinc-800 text-zinc-300 border border-zinc-700 shrink-0">
                                {{ $attachment->category }}
                            </span>
                        @endif
                        <span class="text-[11px] text-zinc-500 shrink-0">{{ number_format($attachment->size / 1024, 1) }} KB</span>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a
                            href="{{ route('attachments.download', $attachment) }}"
                            class="px-2.5 py-1 rounded text-xs font-medium text-zinc-300 bg-zinc-800 hover:bg-zinc-700 transition"
                        >
                            Download
                        </a>
                        <form method="POST" action="{{ route('attachments.destroy', $attachment) }}" onsubmit="return confirm('Delete this attachment?')">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="px-2.5 py-1 rounded text-xs font-medium text-rose-400 hover:text-rose-300 hover:bg-rose-950/50 transition cursor-pointer"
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
