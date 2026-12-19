<?php

namespace App\Services\Storage;

use App\Contracts\Storage\FileStorageInterface;
use App\DTOs\StoredFileData;
use App\Services\Storage\Adapters\LocalFileStorageAdapter;
use App\Services\Storage\Adapters\S3FileStorageAdapter;
use Illuminate\Http\UploadedFile;

class FileStorageService implements FileStorageInterface
{
    public function __construct(
        protected FileStorageInterface $adapter,
    ) {}

    public static function makeFromConfig(?string $disk = null): self
    {
        $configuredDisk = $disk ?? (string) config('filesystems.vault_disk', 'public');
        $driver = config("filesystems.disks.{$configuredDisk}.driver", 'local');

        $adapter = match ($driver) {
            's3' => new S3FileStorageAdapter($configuredDisk),
            default => new LocalFileStorageAdapter($configuredDisk),
        };

        return new self($adapter);
    }

    public function store(UploadedFile $file, string $directory, ?string $disk = null): StoredFileData
    {
        return $this->adapter->store($file, $directory, $disk);
    }

    public function delete(string $path, ?string $disk = null): bool
    {
        return $this->adapter->delete($path, $disk);
    }

    public function url(string $path, ?string $disk = null): string
    {
        return $this->adapter->url($path, $disk);
    }

    public function temporaryUrl(string $path, int $minutes = 15, ?string $disk = null): string
    {
        return $this->adapter->temporaryUrl($path, $minutes, $disk);
    }

    public function exists(string $path, ?string $disk = null): bool
    {
        return $this->adapter->exists($path, $disk);
    }
}
