<?php

namespace App\Http\Controllers;

use App\Http\Requests\MoveDocumentRequest;
use App\Http\Requests\RenameDocumentRequest;
use App\Http\Requests\StoreDocumentRequest;
use App\Enums\UserRole;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Folder;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\DocumentFileService;
use App\Services\DocumentIntegrityService;
use App\Services\DocumentLockService;
use App\Services\DocumentTextIndexer;
use App\Services\DocumentNotificationService;
use App\Services\FolderAccessService;
use App\Services\FolderHierarchy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class DocumentController extends Controller
{
    public function index(Request $request, FolderHierarchy $hierarchy, FolderAccessService $access): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'extension' => ['nullable', 'string', 'max:20', 'regex:/\A\.*[A-Za-z0-9]+\z/'],
            'author_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'fecha_desde' => ['nullable', 'date_format:Y-m-d'],
            'fecha_hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_desde'],
        ]);
        $search = trim($filters['q'] ?? '');
        $extension = isset($filters['extension'])
            ? strtolower(ltrim($filters['extension'], '.'))
            : null;
        $authorId = isset($filters['author_id']) ? (int) $filters['author_id'] : null;
        $hasDocumentFilters = $extension !== null
            || $authorId !== null
            || isset($filters['fecha_desde'])
            || isset($filters['fecha_hasta']);
        $searchMode = $search !== '' || $hasDocumentFilters;
        $folder = $request->filled('folder')
            ? Folder::query()->findOrFail($request->query('folder'))
            : null;

        $breadcrumbs = collect();
        for ($ancestor = $folder; $ancestor; $ancestor = $ancestor->parent) {
            $breadcrumbs->prepend($ancestor);
        }

        if ($searchMode) {
            $folders = collect();
            if ($search !== '' && ! $hasDocumentFilters) {
                $like = '%'.$search.'%';
                $folders = Folder::query()
                    ->select(['id', 'name', 'created_by', 'parent_id'])
                    ->where(fn (Builder $query) => $query
                        ->where('name', 'like', $like)
                        ->orWhereHas('tags', fn (Builder $tagQuery) => $tagQuery->where('name', 'like', $like)))
                    ->where(fn (Builder $query) => $query->whereNull('parent_id')->orWhereHas('parent'))
                    ->with(['creator:id,name', 'tags:id,name'])
                    ->orderBy('name')
                    ->paginate(15, ['*'], 'folder_results_page')
                    ->withQueryString();
            }
            $documentQuery = Document::query()
                ->select([
                    'id',
                    'folder_id',
                    'title',
                    'original_filename',
                    'size_bytes',
                    'current_version',
                    'created_by',
                    'locked_by',
                    'locked_at',
                    'created_at',
                ])
                ->where(fn (Builder $query) => $query->whereNull('folder_id')->orWhereHas('folder'))
                ->with(['folder:id,name', 'creator:id,name', 'lockedBy:id,name', 'tags:id,name'])
                ->orderBy('title');
            if ($search !== '') {
                $like = '%'.$search.'%';
                $documentQuery->where(function (Builder $query) use ($like) {
                    $query->where('title', 'like', $like);
                    $query->orWhere('original_filename', 'like', $like);
                    $query->orWhereHas('folder', fn (Builder $folderQuery) => $folderQuery->where('name', 'like', $like));
                    $query->orWhereHas('tags', fn (Builder $tagQuery) => $tagQuery->where('name', 'like', $like));
                    $query->orWhereHas('versions', fn (Builder $versionQuery) => $versionQuery
                        ->whereColumn('document_versions.version_number', 'documents.current_version')
                        ->where('document_versions.content_text', 'like', $like));
                });
            }
            $this->applyAdvancedFilters(
                $documentQuery,
                $extension,
                $authorId,
                $filters['fecha_desde'] ?? null,
                $filters['fecha_hasta'] ?? null
            );
            $this->addCurrentReviewMetadata($documentQuery);
            $documents = $documentQuery
                ->paginate(15, ['*'], 'document_results_page')
                ->withQueryString();
            $folderRows = $folders instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator
                ? $folders->getCollection()
                : $folders;
        } else {
            $folders = $folder
                ? $folder->children()->select(['id', 'name', 'created_by', 'parent_id'])->with(['creator:id,name', 'tags:id,name'])->orderBy('name')->get()
                : Folder::query()->select(['id', 'name', 'created_by', 'parent_id'])->whereNull('parent_id')->with(['creator:id,name', 'tags:id,name'])->orderBy('name')->get();
            $documentQuery = $folder
                ? $folder->documents()
                : Document::query()->whereNull('folder_id');
            $documentQuery->select([
                'id',
                'folder_id',
                'title',
                'original_filename',
                'size_bytes',
                'current_version',
                'created_by',
                'locked_by',
                'locked_at',
                'created_at',
            ]);
            $this->addCurrentReviewMetadata($documentQuery);
            $documentQuery->with(['creator:id,name', 'lockedBy:id,name', 'tags:id,name']);
            $documents = $documentQuery->latest()->get();
            $folderRows = $folders;
        }

        $visibleFolders = $folderRows->filter(
            fn (Folder $candidate) => $access->allows($request->user(), $candidate, 'read')
        )->values();
        if ($folders instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) {
            $folders->setCollection($visibleFolders);
        } else {
            $folders = $visibleFolders;
        }
        $folderRows = $visibleFolders;

        if ($documents instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) {
            $documents->setCollection($documents->getCollection()
                ->filter(fn (Document $document) => $access->allows($request->user(), $document->folder, 'read'))
                ->values());
        } else {
            $documents = $documents
                ->filter(fn (Document $document) => $access->allows($request->user(), $document->folder, 'read'))
                ->values();
        }

        $foldersBlockedFromTrash = $this->foldersBlockedFromTrash($folderRows, $request);
        $searchIndex = $this->buildSearchIndex();
        $folderOptions = $hierarchy->options();
        $folderMoveOptions = $hierarchy->moveOptions($folderOptions);
        $authorOptions = User::query()->orderBy('name')->get(['id', 'name']);
        $folderPermissionsById = DB::table('folder_role_permissions')
            ->whereIn('folder_id', $folderRows->pluck('id'))
            ->get()
            ->groupBy('folder_id');
        $roles = UserRole::cases();

        return view('documents.index', compact(
            'breadcrumbs',
            'documents',
            'folder',
            'folders',
            'foldersBlockedFromTrash',
            'folderOptions',
            'folderMoveOptions',
            'authorOptions',
            'search',
            'searchMode',
            'hasDocumentFilters',
            'searchIndex',
            'folderPermissionsById',
            'roles'
        ));
    }

    public function liveSearch(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['required', 'string', 'max:120'],
        ]);
        $search = trim($filters['q']);
        if ($search === '') {
            return response()->json(['folders' => [], 'documents' => []]);
        }

        $like = '%'.$search.'%';

        $access = app(FolderAccessService::class);
        $folders = Folder::query()
            ->select(['id', 'name'])
            ->where(fn (Builder $query) => $query
                ->where('name', 'like', $like)
                ->orWhereHas('tags', fn (Builder $tagQuery) => $tagQuery->where('name', 'like', $like)))
            ->with('tags:id,name')
            ->where(fn (Builder $query) => $query->whereNull('parent_id')->orWhereHas('parent'))
            ->orderBy('name')
            ->get()
            ->filter(fn (Folder $folder) => $access->allows($request->user(), $folder, 'read'))
            ->take(8)
            ->map(fn (Folder $folder) => [
                'name' => $folder->name,
                'tags' => $folder->tags->pluck('name'),
                'url' => route('documents.index', ['folder' => $folder->id]),
            ])
            ->values();

        $documentQuery = Document::query()
            ->select(['id', 'folder_id', 'title'])
            ->where(function (Builder $query) use ($like) {
                $query->where('title', 'like', $like);
                $query->orWhere('original_filename', 'like', $like);
                $query->orWhereHas('folder', fn (Builder $folderQuery) => $folderQuery->where('name', 'like', $like));
                $query->orWhereHas('tags', fn (Builder $tagQuery) => $tagQuery->where('name', 'like', $like));
                $query->orWhereHas('versions', fn (Builder $versionQuery) => $versionQuery
                    ->whereColumn('document_versions.version_number', 'documents.current_version')
                    ->where('document_versions.content_text', 'like', $like));
            })
            ->where(fn (Builder $query) => $query->whereNull('folder_id')->orWhereHas('folder'))
            ->with(['folder:id,name', 'tags:id,name'])
            ->orderBy('title')
            ;

        $documentQuery->addSelect(['original_filename', 'size_bytes', 'current_version']);
        $this->addCurrentReviewMetadata($documentQuery);

        $documents = $documentQuery->get()
            ->filter(fn (Document $document) => $access->allows($request->user(), $document->folder, 'read'))
            ->take(12)
            ->map(function (Document $document) {
            return [
                'title' => $document->title,
                'filename' => $document->original_filename,
                'location' => $document->folder?->name ?? 'Carpeta raíz',
                'size' => $this->readableSize((int) $document->size_bytes),
                'version' => (int) $document->current_version,
                'review_status' => $document->current_review_status,
                'review_comment' => $document->current_review_comment,
                'tags' => $document->tags->pluck('name'),
                'actions' => [
                    'preview' => route('documents.preview', $document),
                    'download' => route('documents.download', $document),
                    'history' => route('documents.versions.index', $document),
                ],
            ];
        })->values();

        return response()->json([
            'folders' => $folders,
            'documents' => $documents,
        ]);
    }

    public function store(
        StoreDocumentRequest $request,
        ActivityLogger $activityLogger,
        DocumentIntegrityService $integrity,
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

        try {
            $contentText = $textIndexer->extract($file->getClientOriginalName(), $storagePath);
            $document = DB::transaction(function () use ($activityLogger, $contentText, $data, $file, $sha256, $storagePath, $request) {
                if (! empty($data['folder_id'])) {
                    Folder::query()->lockForUpdate()->findOrFail($data['folder_id']);
                }

                $document = Document::query()->create([
                    'folder_id' => $data['folder_id'] ?? null,
                    'title' => $data['title'],
                    'original_filename' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size_bytes' => $file->getSize(),
                    'storage_path' => $storagePath,
                    'current_version' => 1,
                    'created_by' => $request->user()->id,
                ]);

                $document->versions()->create([
                    'version_number' => 1,
                    'original_filename' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size_bytes' => $file->getSize(),
                    'storage_path' => $storagePath,
                    'sha256' => $sha256,
                    'comment' => $data['comment'] ?? 'Versión inicial',
                    'content_text' => $contentText,
                    'created_by' => $request->user()->id,
                ]);

                $activityLogger->log('upload_document', "Subió el documento {$document->title} (v1).", $document);
                return $document;
            });
        } catch (Throwable $exception) {
            Storage::disk('documents')->delete($storagePath);

            throw $exception;
        }
        $notifications->notifyRoles(
            [UserRole::Administrador, UserRole::Revisor],
            $request->user(),
            'Nuevo documento disponible',
            "Se cargó {$document->title} v1 para revisión.",
            route('documents.versions.index', $document)
        );

        return redirect()
            ->route('documents.index', array_filter(['folder' => $data['folder_id'] ?? null]))
            ->with('status', 'El archivo se subió correctamente.');
    }

    public function rename(
        RenameDocumentRequest $request,
        Document $document,
        ActivityLogger $activityLogger,
        DocumentLockService $locks
    ): RedirectResponse {
        $data = $request->validated();
        DB::transaction(function () use ($activityLogger, $data, $document, $locks, $request) {
            $lockedDocument = Document::query()->lockForUpdate()->findOrFail($document->id);
            $locks->expireIfStale($lockedDocument, $activityLogger);
            abort_if(
                $lockedDocument->isLockedByAnotherUser($request->user()),
                403,
                'No se puede renombrar el documento porque está bloqueado por otro usuario.'
            );

            $previousTitle = $lockedDocument->title;
            $lockedDocument->update(['title' => $data['title']]);
            $activityLogger->log(
                'rename_document',
                "Renombró el documento {$previousTitle} a {$lockedDocument->title}.",
                $lockedDocument
            );
        });

        return back()->with('status', 'El documento se renombró correctamente.');
    }

    public function move(
        MoveDocumentRequest $request,
        Document $document,
        ActivityLogger $activityLogger,
        DocumentLockService $locks,
        FolderAccessService $access
    ): RedirectResponse {
        $data = $request->validated();
        $destinationId = $data['folder_id'] ?? null;
        abort_unless($access->allowsFolderId($request->user(), $destinationId === null ? null : (int) $destinationId, 'edit'), 403);

        DB::transaction(function () use (
            $activityLogger,
            $destinationId,
            $document,
            $locks,
            $request
        ) {
            $lockedDocument = Document::query()->lockForUpdate()->findOrFail($document->id);
            $locks->expireIfStale($lockedDocument, $activityLogger);
            abort_if(
                $lockedDocument->isLockedByAnotherUser($request->user()),
                403,
                'No se puede mover el documento porque está bloqueado por otro usuario.'
            );

            $previousFolder = $lockedDocument->folder_id === null
                ? 'Carpeta raíz'
                : (Folder::query()->find($lockedDocument->folder_id)?->name ?? 'Carpeta raíz');
            $destinationFolder = null;
            if ($destinationId !== null) {
                $destinationFolder = Folder::query()->lockForUpdate()->findOrFail($destinationId);
            }

            $lockedDocument->update(['folder_id' => $destinationId]);
            $activityLogger->log(
                'move_document',
                "Movió el documento {$lockedDocument->title} de {$previousFolder} a ".($destinationFolder?->name ?? 'Carpeta raíz').'.',
                $lockedDocument
            );
        });

        return redirect()
            ->route('documents.index', array_filter(['folder' => $destinationId]))
            ->with('status', 'El documento se movió correctamente.');
    }

    public function download(Document $document, DocumentFileService $files, ActivityLogger $activityLogger)
    {
        [$storagePath, $filename] = $this->fileForUser($document);

        $response = $files->download($storagePath, $filename);
        $activityLogger->log('download_document', "Descargó {$filename} del documento {$document->title}.", $document);

        return $response;
    }

    public function preview(
        Document $document,
        DocumentFileService $files,
        ActivityLogger $activityLogger
    ) {
        [$storagePath, $filename, $versionNumber] = $this->fileForUser($document);
        $response = $files->preview(
            $storagePath,
            $filename,
            $document->title,
            $versionNumber,
            route('documents.download', $document),
            route('documents.versions.index', $document),
            route('documents.preview.file', $document)
        );
        $activityLogger->log(
            'preview_document',
            "Consultó la vista previa de {$filename} del documento {$document->title}.",
            $document
        );

        return $response;
    }

    public function previewFile(
        Document $document,
        DocumentFileService $files,
        ActivityLogger $activityLogger
    ) {
        [$storagePath, $filename, $versionNumber] = $this->fileForUser($document);
        $response = $files->previewFile($storagePath, $filename);
        $activityLogger->log(
            'preview_document_file',
            "Sirvió el archivo de vista previa de {$filename} v{$versionNumber} del documento {$document->title}.",
            $document
        );

        return $response;
    }

    /**
     * @return array{string, string, int}
     */
    private function fileForUser(Document $document): array
    {
        return [$document->storage_path, $document->original_filename, $document->current_version];
    }

    private function foldersBlockedFromTrash(Collection $folderRows, Request $request): array
    {
        if ($request->user()->isAdministrador() || $folderRows->isEmpty()) {
            return [];
        }

        $lockedFolderIds = Document::query()
            ->whereNotNull('folder_id')
            ->whereNotNull('locked_by')
            ->where('locked_by', '!=', $request->user()->id)
            ->where('locked_at', '>=', now()->subHours(2))
            ->pluck('folder_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($lockedFolderIds === []) {
            return [];
        }

        $parentIds = Folder::query()
            ->select(['id', 'parent_id'])
            ->get()
            ->mapWithKeys(fn (Folder $folder) => [(int) $folder->id => $folder->parent_id === null ? null : (int) $folder->parent_id]);
        $blockedFolderIds = [];

        foreach ($lockedFolderIds as $folderId) {
            while ($folderId !== null && ! in_array($folderId, $blockedFolderIds, true)) {
                $blockedFolderIds[] = $folderId;
                $folderId = $parentIds->get($folderId);
            }
        }

        return $folderRows
            ->filter(fn (Folder $folder) => in_array((int) $folder->id, $blockedFolderIds, true))
            ->modelKeys();
    }

    private function readableSize(int $sizeBytes): string
    {
        $size = (float) $sizeBytes;
        $units = ['B', 'KB', 'MB', 'GB'];

        foreach ($units as $unit) {
            if ($size < 1024 || $unit === 'GB') {
                return number_format($size, $unit === 'B' ? 0 : 1).' '.$unit;
            }

            $size /= 1024;
        }

        return number_format($size, 1).' GB';
    }

    private function applyAdvancedFilters(
        Builder|Relation $query,
        ?string $extension,
        ?int $authorId,
        ?string $startDate,
        ?string $endDate
    ): void {
        if ($extension !== null) {
            $pattern = '%.'.$extension;
            $query->where(function (Builder $fileQuery) use ($pattern) {
                $fileQuery->whereRaw('LOWER(documents.original_filename) LIKE ?', [$pattern])
                    ->orWhereHas('versions', fn (Builder $versionQuery) => $versionQuery
                        ->whereColumn('document_versions.version_number', 'documents.current_version')
                        ->whereRaw('LOWER(document_versions.original_filename) LIKE ?', [$pattern]));
            });
        }

        if ($authorId !== null) {
            $query->where(fn (Builder $authorQuery) => $authorQuery
                ->where('documents.created_by', $authorId)
                ->orWhereHas('versions', fn (Builder $versionQuery) => $versionQuery
                    ->whereColumn('document_versions.version_number', 'documents.current_version')
                    ->where('document_versions.created_by', $authorId)));
        }

        if ($startDate !== null || $endDate !== null) {
            $query->whereHas('versions', function (Builder $versionQuery) use ($startDate, $endDate) {
                $versionQuery->whereColumn('document_versions.version_number', 'documents.current_version');
                if ($startDate !== null) {
                    $versionQuery->where(
                        'document_versions.created_at',
                        '>=',
                        Carbon::parse($startDate)->startOfDay()
                    );
                }
                if ($endDate !== null) {
                    $versionQuery->where(
                        'document_versions.created_at',
                        '<=',
                        Carbon::parse($endDate)->endOfDay()
                    );
                }
            });
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildSearchIndex(): array
    {
        $access = app(FolderAccessService::class);
        $user = request()->user();
        $folders = Folder::query()
            ->select(['id', 'name', 'parent_id'])
            ->with('tags:id,name')
            ->orderBy('id')
            ->get()
            ->keyBy('id');
        $folderPaths = [];

        foreach ($folders as $folder) {
            $parts = [];
            $visited = [];
            $current = $folder;
            $validPath = true;

            while ($current) {
                $currentId = (int) $current->id;
                if (isset($visited[$currentId])) {
                    $validPath = false;
                    break;
                }
                $visited[$currentId] = true;
                $parts[] = $current->name;

                if ($current->parent_id === null) {
                    break;
                }

                $current = $folders->get((int) $current->parent_id);
                if (! $current) {
                    $validPath = false;
                }
            }

            if ($validPath) {
                $folderPaths[(int) $folder->id] = implode(' / ', array_reverse($parts));
            }
        }

        $index = [];
        foreach ($folders as $folder) {
            $folderId = (int) $folder->id;
            if (! isset($folderPaths[$folderId]) || ! $access->allows($user, $folder, 'read')) {
                continue;
            }

            $index[] = [
                'id' => $folderId,
                'type' => 'folder',
                'title' => $folder->name,
                'tags' => $folder->tags->pluck('name')->implode(' '),
                'original_filename' => null,
                'folder_path' => $folderPaths[$folderId],
                'current_version' => null,
                'size_formatted' => null,
                'urls' => [
                    'open' => route('documents.index', ['folder' => $folderId]),
                ],
            ];
        }

        $documentQuery = Document::query()
            ->where(fn (Builder $query) => $query->whereNull('folder_id')->orWhereHas('folder'));

        $documentQuery->select([
            'id',
            'folder_id',
            'title',
            'original_filename',
            'size_bytes',
            'current_version',
        ]);
        $documentQuery->with(['folder:id,name', 'tags:id,name']);
        $this->addCurrentReviewMetadata($documentQuery);

        foreach ($documentQuery->orderBy('title')->get() as $document) {
            $folderId = $document->folder_id === null ? null : (int) $document->folder_id;
            if (($folderId !== null && ! isset($folderPaths[$folderId]))
                || ! $access->allows($user, $document->folder, 'read')) {
                continue;
            }

            $documentId = (int) $document->id;

            $index[] = [
                'id' => $documentId,
                'type' => 'document',
                'title' => $document->title,
                'original_filename' => $document->original_filename,
                'tags' => $document->tags->pluck('name')->implode(' '),
                'folder_path' => $folderId === null ? 'Carpeta raíz' : $folderPaths[$folderId],
                'current_version' => (int) $document->current_version,
                'size_formatted' => $this->readableSize((int) $document->size_bytes),
                'review_status' => $document->current_review_status,
                'review_comment' => $document->current_review_comment,
                'tags' => $document->tags->pluck('name')->implode(' '),
                'urls' => [
                    'preview' => route('documents.preview', $documentId),
                    'download' => route('documents.download', $documentId),
                    'history' => route('documents.versions.index', $documentId),
                ],
            ];
        }

        return $index;
    }

    private function addCurrentReviewMetadata(Builder|Relation $query): void
    {
        $query->addSelect([
            'current_review_status' => DocumentVersion::query()
                ->select('review_status')
                ->whereColumn('document_versions.document_id', 'documents.id')
                ->whereColumn('document_versions.version_number', 'documents.current_version')
                ->limit(1),
            'current_review_comment' => DocumentVersion::query()
                ->select('review_comment')
                ->whereColumn('document_versions.document_id', 'documents.id')
                ->whereColumn('document_versions.version_number', 'documents.current_version')
                ->limit(1),
        ]);
    }
}
