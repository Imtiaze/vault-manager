<?php

namespace App\Http\Controllers;

use App\Http\Requests\Attachment\StoreAttachmentRequest;
use App\Models\Attachment;
use App\Services\AttachmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function __construct(
        protected AttachmentService $attachments,
    ) {}

    public function store(StoreAttachmentRequest $request): RedirectResponse|JsonResponse
    {
        $attachment = $this->attachments->upload(
            attachableType: $request->string('attachable_type')->toString(),
            attachableId: $request->integer('attachable_id'),
            file: $request->file('file'),
            category: $request->input('category'),
            uploadedBy: $request->user()?->id,
        );

        if ($request->expectsJson()) {
            return response()->json(['attachment' => $attachment], 201);
        }

        return back()->with('status', 'Attachment uploaded.');
    }

    public function view(Attachment $attachment): StreamedResponse
    {
        return $this->attachments->view($attachment);
    }

    public function download(Attachment $attachment): StreamedResponse
    {
        return $this->attachments->download($attachment);
    }

    public function update(Request $request, Attachment $attachment): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'original_name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:50'],
        ]);

        $updated = $this->attachments->update(
            $attachment,
            $validated['original_name'],
            $validated['category'] ?? null,
        );

        if ($request->expectsJson()) {
            return response()->json(['attachment' => $updated]);
        }

        return back()->with('status', 'Attachment updated.');
    }

    public function destroy(Request $request, Attachment $attachment): RedirectResponse|JsonResponse
    {
        $this->attachments->delete($attachment);

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return back()->with('status', 'Attachment deleted.');
    }
}
