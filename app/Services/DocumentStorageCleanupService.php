<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DocumentStorageCleanupService
{
    /**
     * @return array<int, string>
     */
    public function pathsFor(Document $document): array
    {
        return $document->versions()
            ->pluck('storage_path')
            ->push($document->storage_path)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $paths
     */
    public function deleteUnreferenced(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            abort_unless(
                preg_match('/\A[a-zA-Z0-9._-]+\z/', $path) === 1 && ! str_contains($path, '..'),
                500,
                'Se encontró una ruta de almacenamiento no válida durante la eliminación.'
            );

            $stillReferenced = Document::withTrashed()->where('storage_path', $path)->exists()
                || DocumentVersion::query()->where('storage_path', $path)->exists();

            if (! $stillReferenced && Storage::disk('documents')->exists($path)
                && ! Storage::disk('documents')->delete($path)) {
                throw new RuntimeException("No se pudo borrar el archivo almacenado: {$path}");
            }
        }
    }
}
