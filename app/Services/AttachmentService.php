<?php

namespace App\Services;

use App\Contracts\Storage\FileStorageInterface;
use App\Enums\ActivityAction;
use App\Models\Attachment;
use App\Models\Space;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\Storage;

class AttachmentService
{
    public function __construct(
        protected FileStorageInterface $storage,
        protected ActivityLoggerService $logger,
    ) {}

    public function upload(
        string $attachableType,
        int $attachableId,
        UploadedFile $file,
        ?string $category = null,
        ?int $uploadedBy = null,
    ): Attachment {
        $attachable = $this->resolveAttachable($attachableType, $attachableId);

        // Use 's3' when configured, otherwise keep sensitive vault files on the private 'local' disk.
        $targetDisk = config('filesystems.vault_disk') === 's3' ? 's3' : 'local';
        $directory = sprintf('attachments/%s/%d', $attachableType, $attachableId);

        $stored = $this->storage->store($file, $directory, $targetDisk);

        $attachment = $attachable->attachments()->create([
            'disk' => $stored->disk,
            'path' => $stored->path,
            'original_name' => $stored->originalName,
            'mime_type' => $stored->mimeType,
            'size' => $stored->size,
            'category' => $category,
            'uploaded_by' => $uploadedBy ?? auth()->id(),
        ]);

        $this->logger->log(
            ActivityAction::Created,
            $attachment,
            spaceId: $this->resolveSpaceId($attachable),
            userId: $uploadedBy,
        );

        return $attachment;
    }

    public function download(Attachment $attachment): StreamedResponse
    {
        abort_unless(
            $this->storage->exists($attachment->path, $attachment->disk),
            404,
            'Attachment file not found.'
        );

        return Storage::disk($attachment->disk)->download(
            $attachment->path,
            $attachment->original_name,
            [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-store, private',
            ]
        );
    }

    public function view(Attachment $attachment): StreamedResponse
    {
        abort_unless(
            $this->storage->exists($attachment->path, $attachment->disk),
            404,
            'Attachment file not found.'
        );

        $mime = (string) ($attachment->mime_type ?: 'application/octet-stream');
        $safeInline = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
            'text/plain',
        ];

        if (! in_array($mime, $safeInline, true)) {
            return $this->download($attachment);
        }

        return Storage::disk($attachment->disk)->response(
            $attachment->path,
            $attachment->original_name,
            [
                'Content-Type' => $mime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-store, private',
            ]
        );
    }

    public function update(Attachment $attachment, string $originalName, ?string $category): Attachment
    {
        $attachment->update([
            'original_name' => $originalName,
            'category' => $category ?: null,
        ]);

        $this->logger->log(
            ActivityAction::Updated,
            $attachment,
            spaceId: $this->resolveSpaceId($attachment->attachable),
        );

        return $attachment->fresh();
    }

    public function delete(Attachment $attachment): void
    {
        $spaceId = $this->resolveSpaceId($attachment->attachable);

        $this->storage->delete($attachment->path, $attachment->disk);
        $attachment->delete();

        $this->logger->log(
            ActivityAction::Deleted,
            $attachment,
            spaceId: $spaceId,
        );
    }

    protected function resolveAttachable(string $type, int $id): Model
    {
        $modelClass = Relation::getMorphedModel($type);

        if (! $modelClass || ! is_subclass_of($modelClass, Model::class)) {
            throw new InvalidArgumentException("Invalid attachable type [{$type}].");
        }

        return $modelClass::findOrFail($id);
    }

    protected function resolveSpaceId(?Model $attachable): ?int
    {
        if (! $attachable) {
            return null;
        }

        if ($attachable instanceof Space) {
            return (int) $attachable->id;
        }

        return isset($attachable->space_id) ? (int) $attachable->space_id : null;
    }
}
