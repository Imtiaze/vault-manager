<?php

namespace App\Contracts\Storage;

use App\DTOs\StoredFileData;
use Illuminate\Http\UploadedFile;

interface FileStorageInterface
{
    /**
     * Store an uploaded file in the target directory.
     */
    public function store(UploadedFile $file, string $directory, ?string $disk = null): StoredFileData;

    /**
     * Delete a file from storage.
     */
    public function delete(string $path, ?string $disk = null): bool;

    /**
     * Get the public or download URL for a stored file.
     */
    public function url(string $path, ?string $disk = null): string;

    /**
     * Get a temporary URL for private/expiring access.
     */
    public function temporaryUrl(string $path, int $minutes = 15, ?string $disk = null): string;

    /**
     * Determine whether a file exists at the given path.
     */
    public function exists(string $path, ?string $disk = null): bool;
}
