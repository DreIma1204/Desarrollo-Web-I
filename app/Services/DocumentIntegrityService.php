<?php

namespace App\Services;

use App\Models\Document;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DocumentIntegrityService
{
    public function hashUpload(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        $hash = $realPath === false ? false : hash_file('sha256', $realPath);

        if ($hash === false) {
            throw new RuntimeException('No se pudo calcular el hash SHA-256 del archivo.');
        }

        return $hash;
    }

    public function hasDuplicateVersion(Document $document, string $sha256): bool
    {
        foreach ($document->versions()->get(['sha256', 'storage_path']) as $version) {
            $existingHash = $version->sha256 ?: $this->hashStoredFile($version->storage_path);

            if ($existingHash !== null && hash_equals($existingHash, $sha256)) {
                return true;
            }
        }

        return false;
    }

    public function hashStoredFile(string $storagePath): ?string
    {
        if (! preg_match('/\A[a-zA-Z0-9._-]+\z/', $storagePath) || str_contains($storagePath, '..')) {
            return null;
        }

        $disk = Storage::disk('documents');

        if (! $disk->exists($storagePath)) {
            return null;
        }

        $hash = hash_file('sha256', $disk->path($storagePath));

        if ($hash === false) {
            throw new RuntimeException("No se pudo calcular el hash del archivo almacenado: {$storagePath}");
        }

        return $hash;
    }
}
