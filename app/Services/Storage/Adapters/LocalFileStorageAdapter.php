<?php

namespace App\Services\Storage\Adapters;

use App\Contracts\Storage\FileStorageInterface;
use App\DTOs\StoredFileData;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use RuntimeException;

class LocalFileStorageAdapter implements FileStorageInterface
{
    public function __construct(
        protected string $defaultDisk = 'public',
    ) {}

    public function store(UploadedFile $file, string $directory, ?string $disk = null): StoredFileData
    {
        $targetDisk = $disk ?? $this->defaultDisk;
        $cleanDirectory = trim($directory, '/');
        $storedPath = $file->store($cleanDirectory, $targetDisk);

        if ($storedPath === false) {
            throw new RuntimeException("Failed to store file on disk [{$targetDisk}].");
        }

        return new StoredFileData(
            disk: $targetDisk,
            path: $storedPath,
            originalName: $file->getClientOriginalName(),
            mimeType: $file->getClientMimeType(),
            size: (int) ($file->getSize() ?? 0),
        );
    }

    public function delete(string $path, ?string $disk = null): bool
    {
        $targetDisk = $disk ?? $this->defaultDisk;

        return Storage::disk($targetDisk)->delete($path);
    }

    public function url(string $path, ?string $disk = null): string
    {
        $targetDisk = $disk ?? $this->defaultDisk;

        return Storage::disk($targetDisk)->url($path);
    }

    public function temporaryUrl(string $path, int $minutes = 15, ?string $disk = null): string
    {
        $targetDisk = $disk ?? $this->defaultDisk;

        // Laravel's local disk supports temporaryUrl when 'serve' => true or signed URLs.
        // Fall back to standard url() if temporaryUrl is not supported on the configured disk.
        try {
            return Storage::disk($targetDisk)->temporaryUrl($path, now()->addMinutes($minutes));
        } catch (RuntimeException) {
            return URL::temporarySignedRoute(
                'attachments.download',
                now()->addMinutes($minutes),
                ['disk' => $targetDisk, 'path' => base64_encode($path)],
            );
        }
    }

    public function exists(string $path, ?string $disk = null): bool
    {
        $targetDisk = $disk ?? $this->defaultDisk;

        return Storage::disk($targetDisk)->exists($path);
    }
}
