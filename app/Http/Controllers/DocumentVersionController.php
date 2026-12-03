<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\ReviewDocumentVersionRequest;
use App\Http\Requests\StoreDocumentVersionRequest;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\DocumentShare;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\DocumentFileService;
use App\Services\DocumentIntegrityService;
use App\Services\DocumentLockService;
use App\Services\DocumentTextIndexer;
use App\Services\DocumentNotificationService;
use App\Services\FolderHierarchy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class DocumentVersionController extends Controller
{
    public function index(Document $document, FolderHierarchy $hierarchy, ActivityLogger $activityLogger): View
    {
        $activityLogger->log('view_document_history', "Consultó el historial de {$document->title}.", $document);
        $versions = $document->versions()
            ->with(['creator', 'reviewer', 'comments.user'])
            ->orderByDesc('version_number')
            ->get();
        $folderOptions = $hierarchy->options();
        $shares = DocumentShare::query()->where('document_id', $document->id)->latest()->get();

        return view('documents.versions', compact('document', 'versions', 'folderOptions', 'shares'));
    }

    public function store(
        StoreDocumentVersionRequest $request,
        Document $document,
        ActivityLogger $activityLogger,
        DocumentIntegrityService $integrity,
        DocumentLockService $locks,
        DocumentTextIndexer $textIndexer,
        DocumentNotificationService $notifications
    ): RedirectResponse {
        $data = $request->validated();
        $file = $request->file('file');
        $sha256 = $integrity->hashUpload($file);
        $storagePath = $file->store('', 'documents');

        if ($storagePath === false) {
            throw new RuntimeException('No se pudo guardar el archivo en el almacenamiento privado.');
        }

        $duplicate = false;
        try {
            $contentText = $textIndexer->extract($file->getClientOriginalName(), $storagePath);
            DB::transaction(function () use (
                $activityLogger,
                $data,
                $document,
                $file,
                $locks,
                $request,
                $sha256,
                $storagePath,
                $contentText,
                $integrity,
                &$duplicate
            ) {
                $lockedDocument = Document::query()->lockForUpdate()->findOrFail($document->id);
                $locks->expireIfStale($lockedDocument, $activityLogger);
                $this->abortIfLockedByAnotherUser($lockedDocument, $request->user());

                if ($integrity->hasDuplicateVersion($lockedDocument, $sha256)) {
                    $activityLogger->log(
                        'duplicate_version_rejected',
                        "Rechazó una versión duplicada de {$lockedDocument->title} (SHA-256 {$sha256}).",
                        $lockedDocument
                    );
                    $duplicate = true;

                    return;
                }

                $versionNumber = max(
                    $lockedDocument->current_version,
                    (int) $lockedDocument->versions()->max('version_number')
                ) + 1;

                if ($lockedDocument->locked_by !== null) {
                    $activityLogger->log(
                        'unlock_document',
                        "Liberó {$lockedDocument->title} al guardar la versión v{$versionNumber}.",
                        $lockedDocument
                    );
                }

                $lockedDocument->versions()->create([
                    'version_number' => $versionNumber,
                    'original_filename' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size_bytes' => $file->getSize(),
                    'storage_path' => $storagePath,
                    'sha256' => $sha256,
                    'comment' => $data['comment'],
                    'content_text' => $contentText,
                    'created_by' => $request->user()->id,
                ]);

                $lockedDocument->update([
                    'original_filename' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size_bytes' => $file->getSize(),
                    'storage_path' => $storagePath,
                    'current_version' => $versionNumber,
                    'locked_by' => null,
                    'locked_at' => null,
                ]);

                $activityLogger->log(
                    'upload_version',
                    "Subió la versión v{$versionNumber} de {$lockedDocument->title}.",
                    $lockedDocument
                );
            });
        } catch (Throwable $exception) {
            Storage::disk('documents')->delete($storagePath);

            throw $exception;
        }

        if ($duplicate) {
            if (! Storage::disk('documents')->delete($storagePath)) {
                throw new RuntimeException('No se pudo limpiar el archivo duplicado temporal.');
            }

            return back()
                ->withErrors(['file' => 'Este archivo es idéntico a una versión ya registrada; no se creó otra versión.'])
                ->withInput();
        }
        $document->refresh();
        $notifications->notifyRoles(
            [UserRole::Administrador, UserRole::Revisor],
            $request->user(),
            'Nueva versión disponible',
            "Se cargó {$document->title} v{$document->current_version} para revisión.",
            route('documents.versions.index', $document)
        );

        return redirect()
            ->route('documents.index', array_filter(['folder' => $document->folder_id]))
            ->with('status', 'La nueva versión se guardó correctamente.');
    }

    public function download(
        Document $document,
        DocumentVersion $version,
        DocumentFileService $files,
        ActivityLogger $activityLogger
    ) {
        $version = $this->authorizedVersion($document, $version);

        $response = $files->download($version->storage_path, $version->original_filename);
        $activityLogger->log(
            'download_document_version',
            "Descargó v{$version->version_number} de {$document->title}.",
            $version
        );

        return $response;
    }

    public function preview(
        Document $document,
        DocumentVersion $version,
        DocumentFileService $files,
        ActivityLogger $activityLogger
    ) {
        $version = $this->authorizedVersion($document, $version);
        $response = $files->preview(
            $version->storage_path,
            $version->original_filename,
            $document->title.' · v'.$version->version_number,
            $version->version_number,
            route('documents.versions.download', [$document, $version]),
            route('documents.versions.index', $document),
            route('documents.versions.preview.file', [$document, $version])
        );
        $activityLogger->log(
            'preview_document_version',
            "Consultó la vista previa de v{$version->version_number} de {$document->title}.",
            $version
        );

        return $response;
    }

    public function previewFile(
        Document $document,
        DocumentVersion $version,
        DocumentFileService $files,
        ActivityLogger $activityLogger
    ) {
        $version = $this->authorizedVersion($document, $version);
        $response = $files->previewFile($version->storage_path, $version->original_filename);
        $activityLogger->log(
            'preview_document_version_file',
            "Sirvió el archivo de vista previa de v{$version->version_number} de {$document->title}.",
            $version
        );

        return $response;
    }

    public function review(
        ReviewDocumentVersionRequest $request,
        Document $document,
        DocumentVersion $version,
        ActivityLogger $activityLogger,
        DocumentNotificationService $notifications
    ): RedirectResponse {
        $data = $request->validated();
        DB::transaction(function () use ($activityLogger, $data, $document, $request, $version) {
            $lockedDocument = Document::query()->lockForUpdate()->findOrFail($document->id);
            $reviewedVersion = $lockedDocument->versions()->lockForUpdate()->findOrFail($version->id);
            $previousStatus = $reviewedVersion->review_status;
            $reviewedVersion->update([
                'review_status' => $data['review_status'],
                'review_comment' => $data['review_comment'] ?? null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            $activityLogger->log(
                'review_document_version',
                "Cambió el estado de revisión de {$lockedDocument->title} v{$reviewedVersion->version_number}: {$previousStatus} → {$data['review_status']}".(! empty($data['review_comment']) ? '. Comentario: '.$data['review_comment'] : '.'),
                $reviewedVersion
            );
        });
        $notificationUrl = route('documents.versions.index', $document);
        $notifications->send(
            [$document->creator()->first()],
            $request->user(),
            'Cambio en revisión documental',
            "{$document->title} v{$version->version_number}: {$data['review_status']}. ".($data['review_comment'] ?? ''),
            $notificationUrl
        );
        $notifications->send(
            $notifications->mentionedUsers($data['review_comment'] ?? ''),
            $request->user(),
            "Te mencionaron en la revisión de {$document->title}",
            $data['review_comment'] ?? '',
            $notificationUrl
        );

        return back()->with('status', 'La revisión de la versión se guardó correctamente.');
    }

    public function restore(
        Document $document,
        DocumentVersion $version,
        ActivityLogger $activityLogger,
        DocumentLockService $locks,
        DocumentIntegrityService $integrity,
        DocumentNotificationService $notifications
    ): RedirectResponse {
        DB::transaction(function () use ($activityLogger, $document, $integrity, $locks, $version) {
            $lockedDocument = Document::query()->lockForUpdate()->findOrFail($document->id);
            $locks->expireIfStale($lockedDocument, $activityLogger);
            $this->abortIfLockedByAnotherUser($lockedDocument, request()->user());
            $sourceVersion = $lockedDocument->versions()->findOrFail($version->id);

            abort_unless(
                preg_match('/\A[a-zA-Z0-9._-]+\z/', $sourceVersion->storage_path) === 1
                    && ! str_contains($sourceVersion->storage_path, '..'),
                404
            );
            abort_unless(Storage::disk('documents')->exists($sourceVersion->storage_path), 404);

            $nextVersion = max(
                $lockedDocument->current_version,
                (int) $lockedDocument->versions()->max('version_number')
            ) + 1;
            if ($lockedDocument->locked_by !== null) {
                $activityLogger->log(
                    'unlock_document',
                    "Liberó {$lockedDocument->title} al restaurar la versión v{$nextVersion}.",
                    $lockedDocument
                );
            }

            $lockedDocument->versions()->create([
                'version_number' => $nextVersion,
                'original_filename' => $sourceVersion->original_filename,
                'mime_type' => $sourceVersion->mime_type,
                'size_bytes' => $sourceVersion->size_bytes,
                'storage_path' => $sourceVersion->storage_path,
                'sha256' => $sourceVersion->sha256 ?: $integrity->hashStoredFile($sourceVersion->storage_path),
                'content_text' => $sourceVersion->content_text,
                'comment' => "Restaurada desde v{$sourceVersion->version_number}",
                'created_by' => request()->user()->id,
            ]);

            $lockedDocument->update([
                'original_filename' => $sourceVersion->original_filename,
                'mime_type' => $sourceVersion->mime_type,
                'size_bytes' => $sourceVersion->size_bytes,
                'storage_path' => $sourceVersion->storage_path,
                'current_version' => $nextVersion,
                'locked_by' => null,
                'locked_at' => null,
            ]);

            $activityLogger->log(
                'restore_version',
                "Restauró v{$sourceVersion->version_number} de {$lockedDocument->title} como v{$nextVersion}.",
                $lockedDocument
            );
        });
        $document->refresh();
        $notifications->notifyRoles(
            [UserRole::Administrador, UserRole::Revisor],
            request()->user(),
            'Nueva versión restaurada',
            "Se creó {$document->title} v{$document->current_version} restaurando una versión anterior.",
            route('documents.versions.index', $document)
        );

        return redirect()
            ->route('documents.index', array_filter(['folder' => $document->folder_id]))
            ->with('status', 'La versión se restauró como una nueva versión.');
    }

    private function authorizedVersion(Document $document, DocumentVersion $version): DocumentVersion
    {
        return $document->versions()->findOrFail($version->id);
    }

    private function abortIfLockedByAnotherUser(Document $document, User $user): void
    {
        if ($document->isLockedByAnotherUser($user)) {
            $owner = $document->lockedBy()->value('name') ?? 'otro usuario';

            abort(403, "El documento está bloqueado por {$owner}. Desbloquéelo antes de continuar.");
        }
    }
}
