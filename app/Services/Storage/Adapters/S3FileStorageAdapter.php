<?php

namespace App\Services\Storage\Adapters;

use App\Contracts\Storage\FileStorageInterface;
use App\DTOs\StoredFileData;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class S3FileStorageAdapter implements FileStorageInterface
{
    public function __construct(
        protected string $defaultDisk = 's3',
    ) {}

    public function store(UploadedFile $file, string $directory, ?string $disk = null): StoredFileData
    {
        $targetDisk = $disk ?? $this->defaultDisk;
        $cleanDirectory = trim($directory, '/');
        $storedPath = $file->store($cleanDirectory, $targetDisk);

        if ($storedPath === false) {
            throw new RuntimeException("Failed to store file on S3 disk [{$targetDisk}].");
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

        return Storage::disk($targetDisk)->temporaryUrl($path, now()->addMinutes($minutes));
    }

    public function exists(string $path, ?string $disk = null): bool
    {
        $targetDisk = $disk ?? $this->defaultDisk;

        return Storage::disk($targetDisk)->exists($path);
    }
}
