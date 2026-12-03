<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use ZipArchive;

class ProjectBackupService
{
    private const TABLES = [
        'users',
        'folders',
        'folder_role_permissions',
        'documents',
        'document_versions',
        'tags',
        'taggables',
        'document_comments',
        'document_shares',
        'activity_logs',
        'notifications',
        'personal_access_tokens',
    ];

    public function create(): string
    {
        $this->ensureZipAvailable();
        $directory = storage_path('app/private-backups');
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('No se pudo crear el directorio privado de respaldos.');
        }

        $path = $directory.DIRECTORY_SEPARATOR.'backup-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(5)).'.zip';
        $database = [];
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table)) {
                $database[$table] = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
            }
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el archivo de respaldo.');
        }

        try {
            $zip->addFromString('manifest.json', json_encode([
                'format' => 1,
                'created_at' => now()->toIso8601String(),
                'restore_mode' => 'merge',
            ], JSON_THROW_ON_ERROR));
            $zip->addFromString('database.json', json_encode($database, JSON_THROW_ON_ERROR));

            $disk = Storage::disk('documents');
            foreach (DB::table('document_versions')->pluck('storage_path')->unique() as $storagePath) {
                if (! is_string($storagePath) || preg_match('/\A[a-zA-Z0-9._-]+\z/', $storagePath) !== 1 || str_contains($storagePath, '..')) {
                    continue;
                }
                if ($disk->exists($storagePath)) {
                    if (! $zip->addFile($disk->path($storagePath), 'documents/'.$storagePath)) {
                        throw new RuntimeException('No se pudo agregar un archivo privado al respaldo.');
                    }
                }
            }
        } finally {
            $zip->close();
        }

        return $path;
    }

    public function restore(string $archivePath): int
    {
        $this->ensureZipAvailable();
        $zip = new ZipArchive;
        if ($zip->open($archivePath) !== true) {
            throw new RuntimeException('El archivo no es un respaldo ZIP válido.');
        }

        try {
            $manifestEntry = $zip->statName('manifest.json');
            if ($manifestEntry === false || $manifestEntry['size'] > 1048576) {
                throw new RuntimeException('El respaldo no contiene un manifiesto válido.');
            }
            $manifestContents = $zip->getFromName('manifest.json');
            if ($manifestContents === false) {
                throw new RuntimeException('No se pudo leer el manifiesto del respaldo.');
            }
            try {
                $manifest = json_decode($manifestContents, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException $exception) {
                throw new RuntimeException('El manifiesto del respaldo no contiene JSON válido.', 0, $exception);
            }
            if (! is_array($manifest) || ($manifest['format'] ?? null) !== 1) {
                throw new RuntimeException('La versión del respaldo no es compatible.');
            }
            $databaseEntry = $zip->statName('database.json');
            if ($databaseEntry === false || $databaseEntry['size'] > 134217728) {
                throw new RuntimeException('El respaldo no contiene un archivo de base de datos válido o supera el tamaño permitido.');
            }
            $databaseContents = $zip->getFromName('database.json');
            if ($databaseContents === false) {
                throw new RuntimeException('No se pudo leer la base de datos del respaldo.');
            }
            try {
                $payload = json_decode($databaseContents, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException $exception) {
                throw new RuntimeException('La base de datos del respaldo no contiene JSON válido.', 0, $exception);
            }
            if (! is_array($payload)) {
                throw new RuntimeException('El respaldo no contiene datos de base de datos válidos.');
            }

            $fileEntries = [];
            $totalUncompressedBytes = 0;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->getNameIndex($index);
                if (! is_string($entry) || ! str_starts_with($entry, 'documents/')) {
                    continue;
                }
                $stat = $zip->statIndex($index);
                $entrySize = (int) ($stat['size'] ?? 0);
                $totalUncompressedBytes += $entrySize;
                if ($entrySize > 536870912 || $totalUncompressedBytes > 2147483648) {
                    throw new RuntimeException('El respaldo supera el tamaño máximo admitido para archivos privados.');
                }
                $filename = substr($entry, strlen('documents/'));
                if (preg_match('/\A[a-zA-Z0-9._-]+\z/', $filename) !== 1 || str_contains($filename, '..')) {
                    throw new RuntimeException('El respaldo contiene una ruta de archivo no permitida.');
                }
                $fileEntries[$filename] = $entry;
            }

            DB::transaction(function () use ($payload) {
                foreach (self::TABLES as $table) {
                    if (! Schema::hasTable($table) || ! isset($payload[$table]) || ! is_array($payload[$table])) {
                        continue;
                    }
                    foreach (array_chunk($payload[$table], 250) as $chunk) {
                        if ($chunk !== []) {
                            DB::table($table)->insertOrIgnore($chunk);
                        }
                    }
                }
            });

            $disk = Storage::disk('documents');
            foreach ($fileEntries as $filename => $entry) {
                if ($disk->exists($filename)) {
                    continue;
                }
                $stream = $zip->getStream($entry);
                if ($stream === false) {
                    throw new RuntimeException('No se pudo leer un archivo del respaldo.');
                }
                try {
                    if (! $disk->put($filename, $stream)) {
                        throw new RuntimeException('No se pudo restaurar un archivo privado del respaldo.');
                    }
                } finally {
                    fclose($stream);
                }
            }

            return count($fileEntries);
        } finally {
            $zip->close();
        }
    }

    private function ensureZipAvailable(): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión PHP ZIP debe estar habilitada para respaldos.');
        }
    }
}
