<?php

namespace App\Console\Commands;

use App\Models\Document;
use App\Models\Folder;
use App\Services\ActivityLogger;
use App\Services\DocumentLockService;
use App\Services\DocumentStorageCleanupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupDocuments extends Command
{
    protected $signature = 'documents:cleanup';

    protected $description = 'Purga elementos vencidos de la papelera y libera bloqueos caducados.';

    public function handle(
        ActivityLogger $activityLogger,
        DocumentLockService $lockService,
        DocumentStorageCleanupService $storageCleanup
    ): int {
        $retentionDays = max(0, (int) config('filesystems.trash_retention_days', 30));
        $cutoff = now()->subDays($retentionDays);
        $storagePaths = [];
        $purgedDocuments = 0;
        $purgedFolders = 0;

        $documentIds = Document::onlyTrashed()
            ->where('deleted_at', '<', $cutoff)
            ->pluck('id');

        foreach ($documentIds as $documentId) {
            $paths = DB::transaction(function () use ($documentId, $cutoff, $activityLogger, $storageCleanup) {
                $document = Document::withTrashed()->lockForUpdate()->find($documentId);

                if (! $document || ! $document->trashed() || ! $document->deleted_at->lt($cutoff)) {
                    return [];
                }

                $paths = $storageCleanup->pathsFor($document);
                $activityLogger->log(
                    'purge_trash_document',
                    "Purgó definitivamente el documento {$document->title} tras vencer su retención.",
                    $document
                );
                $document->forceDelete();

                return $paths;
            });

            if ($paths !== []) {
                $purgedDocuments++;
                $storagePaths = array_merge($storagePaths, $paths);
            }
        }

        do {
            $purgedFolderInPass = false;
            $folderIds = Folder::onlyTrashed()
                ->where('deleted_at', '<', $cutoff)
                ->pluck('id');

            foreach ($folderIds as $folderId) {
                $purged = DB::transaction(function () use ($folderId, $cutoff, $activityLogger) {
                    $folder = Folder::withTrashed()->lockForUpdate()->find($folderId);

                    if (
                        ! $folder
                        || ! $folder->trashed()
                        || ! $folder->deleted_at->lt($cutoff)
                        || $folder->children()->withTrashed()->exists()
                        || $folder->documents()->withTrashed()->exists()
                    ) {
                        return false;
                    }

                    $activityLogger->log(
                        'purge_trash_folder',
                        "Purgó definitivamente la carpeta {$folder->name} tras vencer su retención.",
                        $folder
                    );
                    $folder->forceDelete();

                    return true;
                });

                if ($purged) {
                    $purgedFolderInPass = true;
                    $purgedFolders++;
                }
            }
        } while ($purgedFolderInPass);

        $storageCleanup->deleteUnreferenced($storagePaths);

        $lockCutoff = now()->subHours(DocumentLockService::EXPIRATION_HOURS);
        $lockedDocumentIds = Document::withTrashed()
            ->whereNotNull('locked_by')
            ->where(function ($query) use ($lockCutoff) {
                $query->whereNull('locked_at')
                    ->orWhere('locked_at', '<', $lockCutoff);
            })
            ->pluck('id');
        $releasedLocks = 0;

        foreach ($lockedDocumentIds as $documentId) {
            $released = DB::transaction(function () use ($documentId, $lockService, $activityLogger) {
                $document = Document::withTrashed()->lockForUpdate()->find($documentId);

                return $document && $lockService->expireIfStale($document, $activityLogger);
            });

            if ($released) {
                $releasedLocks++;
            }
        }

        $this->info(
            "Documentos purgados: {$purgedDocuments}; carpetas purgadas: {$purgedFolders}; bloqueos liberados: {$releasedLocks}."
        );

        return self::SUCCESS;
    }
}
