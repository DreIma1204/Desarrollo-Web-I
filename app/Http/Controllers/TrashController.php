<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Folder;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Illuminate\Support\Str;

class TrashController extends Controller
{
    public function index(): View
    {
        $documents = Document::onlyTrashed()
            ->with(['creator', 'deletedBy', 'lockedBy'])
            ->orderByDesc('deleted_at')
            ->paginate(10, ['*'], 'document_page');

        $folders = Folder::onlyTrashed()
            ->with(['creator', 'deletedBy'])
            ->orderByDesc('deleted_at')
            ->paginate(10, ['*'], 'folder_page');

        $parentIds = $documents->pluck('folder_id')
            ->merge($folders->pluck('parent_id'))
            ->filter()
            ->unique()
            ->all();
        $trashedParentIds = Folder::onlyTrashed()
            ->whereIn('id', $parentIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return view('trash.index', compact('documents', 'folders', 'trashedParentIds'));
    }

    public function destroyDocument(Document $document, Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        DB::transaction(function () use ($document, $request, $activityLogger) {
            $document = Document::query()->lockForUpdate()->findOrFail($document->id);
            $this->ensureNotLockedByAnotherUser($document, $request->user());
            $trashBatchId = (string) Str::uuid();

            if ($document->locked_by !== null) {
                $activityLogger->log('unlock_document', "Desbloqueó {$document->title} al enviarlo a la papelera.", $document);
            }

            $document->update([
                'deleted_by' => $request->user()->id,
                'trash_batch_id' => $trashBatchId,
                'locked_by' => null,
                'locked_at' => null,
            ]);
            $document->delete();
            $activityLogger->log('delete_document', "Envió el documento {$document->title} a la papelera.", $document);
        });

        return back()->with('status', 'El documento se movió a la papelera.');
    }

    public function destroyFolder(Folder $folder, Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        DB::transaction(function () use ($folder, $request, $activityLogger) {
            $folder = Folder::query()->lockForUpdate()->findOrFail($folder->id);
            $this->ensureFolderHasNoOtherUserLocks($folder, $request->user());
            $this->trashFolderTree($folder, $request->user(), (string) Str::uuid(), $activityLogger);
        });

        return back()->with('status', 'La carpeta y su contenido se movieron a la papelera.');
    }

    public function restoreDocument(Document $document, Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        DB::transaction(function () use ($document, $request, $activityLogger) {
            $document = Document::withTrashed()->lockForUpdate()->findOrFail($document->id);
            abort_unless($document->trashed(), 404);
            $this->ensureCanRestore($document->deleted_by, $request->user());
            $this->ensureParentIsActive($document->folder_id);

            $document->update([
                'deleted_by' => null,
                'trash_batch_id' => null,
            ]);
            $document->restore();
            $activityLogger->log('restore_document', "Restauró el documento {$document->title} desde la papelera.", $document);
        });

        return back()->with('status', 'El documento se restauró correctamente.');
    }

    public function restoreFolder(Folder $folder, Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        DB::transaction(function () use ($folder, $request, $activityLogger) {
            $folder = Folder::withTrashed()->lockForUpdate()->findOrFail($folder->id);
            abort_unless($folder->trashed(), 404);
            $this->ensureCanRestore($folder->deleted_by, $request->user());
            $this->ensureParentIsActive($folder->parent_id);

            $deletionOwnerId = (int) $folder->deleted_by;
            $this->restoreFolderTree($folder, $deletionOwnerId, $folder->trash_batch_id, $activityLogger);
        });

        return back()->with('status', 'La carpeta y su contenido se restauraron correctamente.');
    }

    public function forceDeleteDocument(Document $document, ActivityLogger $activityLogger): RedirectResponse
    {
        abort_unless($document->trashed(), 404);

        $paths = DB::transaction(function () use ($document, $activityLogger) {
            $document = Document::withTrashed()->lockForUpdate()->findOrFail($document->id);
            abort_unless($document->trashed(), 404);

            $paths = $this->documentStoragePaths($document);
            $activityLogger->log('force_delete_document', "Eliminó definitivamente el documento {$document->title}.", $document);
            $document->forceDelete();

            return $paths;
        });

        $this->purgeUnreferencedFiles($paths);

        return back()->with('status', 'El documento se eliminó definitivamente.');
    }

    public function forceDeleteFolder(Folder $folder, ActivityLogger $activityLogger): RedirectResponse
    {
        abort_unless($folder->trashed(), 404);

        $paths = DB::transaction(function () use ($folder, $activityLogger) {
            $folder = Folder::withTrashed()->lockForUpdate()->findOrFail($folder->id);
            abort_unless($folder->trashed(), 404);

            return $this->forceDeleteFolderTree($folder, $activityLogger);
        });

        $this->purgeUnreferencedFiles($paths);

        return back()->with('status', 'La carpeta y su contenido se eliminaron definitivamente.');
    }

    private function trashFolderTree(Folder $folder, User $user, string $trashBatchId, ActivityLogger $activityLogger): void
    {
        $children = Folder::query()
            ->where('parent_id', $folder->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($children as $child) {
            $this->trashFolderTree($child, $user, $trashBatchId, $activityLogger);
        }

        $documents = Document::query()
            ->where('folder_id', $folder->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($documents as $document) {
            $this->ensureNotLockedByAnotherUser($document, $user);

            if ($document->locked_by !== null) {
                $activityLogger->log('unlock_document', "Desbloqueó {$document->title} al enviar su carpeta a la papelera.", $document);
            }

            $document->update([
                'deleted_by' => $user->id,
                'trash_batch_id' => $trashBatchId,
                'locked_by' => null,
                'locked_at' => null,
            ]);
            $document->delete();
            $activityLogger->log('delete_document', "Envió el documento {$document->title} a la papelera al eliminar una carpeta.", $document);
        }

        $folder->update([
            'deleted_by' => $user->id,
            'trash_batch_id' => $trashBatchId,
        ]);
        $folder->delete();
        $activityLogger->log('delete_folder', "Envió la carpeta {$folder->name} a la papelera.", $folder);
    }

    private function restoreFolderTree(
        Folder $folder,
        int $deletionOwnerId,
        ?string $trashBatchId,
        ActivityLogger $activityLogger
    ): void
    {
        $folder->update([
            'deleted_by' => null,
            'trash_batch_id' => null,
        ]);
        $folder->restore();
        $activityLogger->log('restore_folder', "Restauró la carpeta {$folder->name} desde la papelera.", $folder);

        $children = Folder::withTrashed()
            ->where('parent_id', $folder->id)
            ->whereNotNull('deleted_at')
            ->where('deleted_by', $deletionOwnerId)
            ->where('trash_batch_id', $trashBatchId)
            ->get();

        foreach ($children as $child) {
            $this->restoreFolderTree($child, $deletionOwnerId, $trashBatchId, $activityLogger);
        }

        $documents = Document::withTrashed()
            ->where('folder_id', $folder->id)
            ->whereNotNull('deleted_at')
            ->where('deleted_by', $deletionOwnerId)
            ->where('trash_batch_id', $trashBatchId)
            ->get();

        foreach ($documents as $document) {
            $document->update([
                'deleted_by' => null,
                'trash_batch_id' => null,
            ]);
            $document->restore();
            $activityLogger->log('restore_document', "Restauró el documento {$document->title} junto con su carpeta.", $document);
        }
    }

    private function ensureCanRestore(?int $deletionOwnerId, User $user): void
    {
        if (! $user->isAdministrador() && (int) $deletionOwnerId !== (int) $user->id) {
            abort(403, 'Un Editor solo puede restaurar elementos que él mismo envió a la papelera.');
        }
    }

    private function ensureParentIsActive(?int $parentId): void
    {
        if ($parentId === null) {
            return;
        }

        $parent = Folder::withTrashed()->findOrFail($parentId);
        abort_if($parent->trashed(), 403, 'Restaure primero la carpeta superior.');
    }

    private function ensureNotLockedByAnotherUser(Document $document, User $user): void
    {
        if (! $user->isAdministrador() && $document->isLockedByAnotherUser($user)) {
            $owner = $document->lockedBy()->value('name') ?? 'otro usuario';

            abort(403, "No se puede enviar a la papelera: el documento está bloqueado por {$owner}.");
        }
    }

    private function ensureFolderHasNoOtherUserLocks(Folder $folder, User $user): void
    {
        if ($user->isAdministrador()) {
            return;
        }

        foreach ($this->activeDocumentsInTree($folder) as $document) {
            $this->ensureNotLockedByAnotherUser($document, $user);
        }
    }

    private function activeDocumentsInTree(Folder $folder): Collection
    {
        $documents = $folder->documents()->get();

        foreach ($folder->children()->get() as $child) {
            $documents = $documents->merge($this->activeDocumentsInTree($child));
        }

        return $documents;
    }

    /**
     * @return array<int, string>
     */
    private function forceDeleteFolderTree(Folder $folder, ActivityLogger $activityLogger): array
    {
        $paths = [];

        foreach ($folder->children()->withTrashed()->get() as $child) {
            $paths = array_merge($paths, $this->forceDeleteFolderTree($child, $activityLogger));
        }

        foreach ($folder->documents()->withTrashed()->get() as $document) {
            $paths = array_merge($paths, $this->documentStoragePaths($document));
            $activityLogger->log('force_delete_document', "Eliminó definitivamente el documento {$document->title} con su carpeta.", $document);
            $document->forceDelete();
        }

        $activityLogger->log('force_delete_folder', "Eliminó definitivamente la carpeta {$folder->name}.", $folder);
        $folder->forceDelete();

        return $paths;
    }

    /**
     * @return array<int, string>
     */
    private function documentStoragePaths(Document $document): array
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
    private function purgeUnreferencedFiles(array $paths): void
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
