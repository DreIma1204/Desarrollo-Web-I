<?php

namespace App\Http\Controllers;

use App\Enums\DocumentReviewStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreDocumentRequest;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Folder;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\DocumentFileService;
use App\Services\DocumentIntegrityService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $search = trim($filters['q'] ?? '');
        $searchMode = $search !== '';
        $isReader = $request->user()->role === UserRole::Lector;

        $folder = $request->filled('folder')
            ? Folder::query()->findOrFail($request->query('folder'))
            : null;

        $breadcrumbs = collect();
        for ($ancestor = $folder; $ancestor; $ancestor = $ancestor->parent) {
            $breadcrumbs->prepend($ancestor);
        }

        if ($searchMode) {
            $like = '%'.$search.'%';
            $folders = Folder::query()
                ->select(['id', 'name', 'created_by', 'parent_id'])
                ->where('name', 'like', $like)
                ->where(fn (Builder $query) => $query->whereNull('parent_id')->orWhereHas('parent'))
                ->with('creator:id,name')
                ->orderBy('name')
                ->paginate(15, ['*'], 'folder_results_page')
                ->withQueryString();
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
                ->where(function (Builder $query) use ($isReader, $like) {
                    $query->where('title', 'like', $like);
                    if ($isReader) {
                        $query->orWhereHas('versions', fn (Builder $versionQuery) => $versionQuery
                            ->where('review_status', DocumentReviewStatus::Aprobado->value)
                            ->where('original_filename', 'like', $like));
                    } else {
                        $query->orWhere('original_filename', 'like', $like);
                    }
                    $query->orWhereHas('folder', fn (Builder $folderQuery) => $folderQuery->where('name', 'like', $like));
                })
                ->where(fn (Builder $query) => $query->whereNull('folder_id')->orWhereHas('folder'))
                ->with(['folder:id,name'])
                ->orderBy('title');
            if ($isReader) {
                $documentQuery
                    ->whereHas('versions', fn (Builder $query) => $query->where('review_status', DocumentReviewStatus::Aprobado->value))
                    ->with(['latestApprovedVersionRelation' => fn ($query) => $query
                        ->select([
                            'document_versions.id',
                            'document_versions.document_id',
                            'document_versions.version_number',
                            'document_versions.original_filename',
                            'document_versions.size_bytes',
                            'document_versions.created_by',
                            'document_versions.created_at',
                        ])
                        ->with('creator:id,name')]);
            } else {
                $documentQuery->with(['creator:id,name', 'lockedBy:id,name']);
            }
            $documents = $documentQuery
                ->paginate(15, ['*'], 'document_results_page')
                ->withQueryString();
            $folderRows = $folders->getCollection();
        } else {
            $folders = $folder
                ? $folder->children()->select(['id', 'name', 'created_by', 'parent_id'])->with('creator:id,name')->orderBy('name')->get()
                : Folder::query()->select(['id', 'name', 'created_by', 'parent_id'])->whereNull('parent_id')->with('creator:id,name')->orderBy('name')->get();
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
            if ($isReader) {
                $documentQuery
                    ->whereHas('versions', fn (Builder $query) => $query->where('review_status', DocumentReviewStatus::Aprobado->value))
                    ->with(['latestApprovedVersionRelation' => fn ($query) => $query
                        ->select([
                            'document_versions.id',
                            'document_versions.document_id',
                            'document_versions.version_number',
                            'document_versions.original_filename',
                            'document_versions.size_bytes',
                            'document_versions.created_by',
                            'document_versions.created_at',
                        ])
                        ->with('creator:id,name')]);
            } else {
                $documentQuery->with(['creator:id,name', 'lockedBy:id,name']);
            }
            $documents = $documentQuery->latest()->get();
            $folderRows = $folders;
        }

        $foldersBlockedFromTrash = $this->foldersBlockedFromTrash($folderRows, $request);
        $searchIndex = $this->buildSearchIndex($request->user());

        return view('documents.index', compact(
            'breadcrumbs',
            'documents',
            'folder',
            'folders',
            'foldersBlockedFromTrash',
            'search',
            'searchMode',
            'searchIndex'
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

        $user = $request->user();
        $isReader = $user->role === UserRole::Lector;
        $like = '%'.$search.'%';

        $folders = Folder::query()
            ->select(['id', 'name'])
            ->where('name', 'like', $like)
            ->where(fn (Builder $query) => $query->whereNull('parent_id')->orWhereHas('parent'))
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(fn (Folder $folder) => [
                'name' => $folder->name,
                'url' => route('documents.index', ['folder' => $folder->id]),
            ])
            ->values();

        $documentQuery = Document::query()
            ->select(['id', 'folder_id', 'title'])
            ->where(function (Builder $query) use ($isReader, $like) {
                $query->where('title', 'like', $like);
                if ($isReader) {
                    $query->orWhereHas('versions', fn (Builder $versionQuery) => $versionQuery
                        ->where('review_status', DocumentReviewStatus::Aprobado->value)
                        ->where('original_filename', 'like', $like));
                } else {
                    $query->orWhere('original_filename', 'like', $like);
                }
                $query->orWhereHas('folder', fn (Builder $folderQuery) => $folderQuery->where('name', 'like', $like));
            })
            ->where(fn (Builder $query) => $query->whereNull('folder_id')->orWhereHas('folder'))
            ->with('folder:id,name')
            ->orderBy('title')
            ->limit(12);

        if ($isReader) {
            $documentQuery
                ->whereHas('versions', fn (Builder $query) => $query->where('review_status', DocumentReviewStatus::Aprobado->value))
                ->addSelect([
                    'approved_version_number' => DocumentVersion::query()
                        ->select('version_number')
                        ->whereColumn('document_id', 'documents.id')
                        ->where('review_status', DocumentReviewStatus::Aprobado->value)
                        ->orderByDesc('version_number')
                        ->limit(1),
                    'approved_original_filename' => DocumentVersion::query()
                        ->select('original_filename')
                        ->whereColumn('document_id', 'documents.id')
                        ->where('review_status', DocumentReviewStatus::Aprobado->value)
                        ->orderByDesc('version_number')
                        ->limit(1),
                    'approved_size_bytes' => DocumentVersion::query()
                        ->select('size_bytes')
                        ->whereColumn('document_id', 'documents.id')
                        ->where('review_status', DocumentReviewStatus::Aprobado->value)
                        ->orderByDesc('version_number')
                        ->limit(1),
                ]);
        } else {
            $documentQuery->addSelect(['original_filename', 'size_bytes', 'current_version']);
        }

        $documents = $documentQuery->get()->map(function (Document $document) use ($isReader) {
            $filename = $isReader ? $document->approved_original_filename : $document->original_filename;
            $sizeBytes = (int) ($isReader ? $document->approved_size_bytes : $document->size_bytes);
            $version = (int) ($isReader ? $document->approved_version_number : $document->current_version);

            return [
                'title' => $document->title,
                'filename' => $filename,
                'location' => $document->folder?->name ?? 'Carpeta raíz',
                'size' => $this->readableSize($sizeBytes),
                'version' => $version,
                'actions' => [
                    'preview' => route('documents.preview', $document),
                    'download' => route('documents.download', $document),
                    'history' => $isReader ? null : route('documents.versions.index', $document),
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
        DocumentIntegrityService $integrity
    ): RedirectResponse {
        $data = $request->validated();
        $file = $request->file('file');
        $sha256 = $integrity->hashUpload($file);
        $storagePath = $file->store('', 'documents');

        if ($storagePath === false) {
            throw new RuntimeException('No se pudo guardar el archivo en el almacenamiento privado.');
        }

        try {
            DB::transaction(function () use ($activityLogger, $data, $file, $sha256, $storagePath, $request) {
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
                    'comment' => null,
                    'created_by' => $request->user()->id,
                ]);

                $activityLogger->log('upload_document', "Subió el documento {$document->title} (v1).", $document);
            });
        } catch (Throwable $exception) {
            Storage::disk('documents')->delete($storagePath);

            throw $exception;
        }

        return redirect()
            ->route('documents.index', array_filter(['folder' => $data['folder_id'] ?? null]))
            ->with('status', 'El archivo se subió correctamente.');
    }

    public function download(Document $document, DocumentFileService $files)
    {
        [$storagePath, $filename] = $this->fileForUser($document, request()->user());

        return $files->download($storagePath, $filename);
    }

    public function preview(
        Document $document,
        DocumentFileService $files,
        ActivityLogger $activityLogger
    ) {
        [$storagePath, $filename, $versionNumber] = $this->fileForUser($document, request()->user());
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
        [$storagePath, $filename, $versionNumber] = $this->fileForUser($document, request()->user());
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
    private function fileForUser(Document $document, \App\Models\User $user): array
    {
        if ($user->role === UserRole::Lector) {
            $version = $document->latestApprovedVersion();
            abort_unless($version, 404);

            return [$version->storage_path, $version->original_filename, $version->version_number];
        }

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

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildSearchIndex(User $user): array
    {
        $folders = Folder::query()
            ->select(['id', 'name', 'parent_id'])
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
            if (! isset($folderPaths[$folderId])) {
                continue;
            }

            $index[] = [
                'id' => $folderId,
                'type' => 'folder',
                'title' => $folder->name,
                'original_filename' => null,
                'folder_path' => $folderPaths[$folderId],
                'current_version' => null,
                'size_formatted' => null,
                'urls' => [
                    'open' => route('documents.index', ['folder' => $folderId]),
                ],
            ];
        }

        $isReader = $user->role === UserRole::Lector;
        $documentQuery = Document::query()
            ->where(fn (Builder $query) => $query->whereNull('folder_id')->orWhereHas('folder'));

        if ($isReader) {
            $documentQuery
                ->select(['id', 'folder_id', 'title'])
                ->whereHas('versions', fn (Builder $query) => $query
                    ->where('review_status', DocumentReviewStatus::Aprobado->value))
                ->addSelect([
                    'approved_version_number' => DocumentVersion::query()
                        ->select('version_number')
                        ->whereColumn('document_id', 'documents.id')
                        ->where('review_status', DocumentReviewStatus::Aprobado->value)
                        ->orderByDesc('version_number')
                        ->limit(1),
                    'approved_original_filename' => DocumentVersion::query()
                        ->select('original_filename')
                        ->whereColumn('document_id', 'documents.id')
                        ->where('review_status', DocumentReviewStatus::Aprobado->value)
                        ->orderByDesc('version_number')
                        ->limit(1),
                    'approved_size_bytes' => DocumentVersion::query()
                        ->select('size_bytes')
                        ->whereColumn('document_id', 'documents.id')
                        ->where('review_status', DocumentReviewStatus::Aprobado->value)
                        ->orderByDesc('version_number')
                        ->limit(1),
                ]);
        } else {
            $documentQuery->select([
                'id',
                'folder_id',
                'title',
                'original_filename',
                'size_bytes',
                'current_version',
            ]);
        }

        foreach ($documentQuery->orderBy('title')->get() as $document) {
            $folderId = $document->folder_id === null ? null : (int) $document->folder_id;
            if ($folderId !== null && ! isset($folderPaths[$folderId])) {
                continue;
            }

            $filename = $isReader ? $document->approved_original_filename : $document->original_filename;
            $sizeBytes = (int) ($isReader ? $document->approved_size_bytes : $document->size_bytes);
            $version = (int) ($isReader ? $document->approved_version_number : $document->current_version);
            $documentId = (int) $document->id;

            $index[] = [
                'id' => $documentId,
                'type' => 'document',
                'title' => $document->title,
                'original_filename' => $filename,
                'folder_path' => $folderId === null ? 'Carpeta raíz' : $folderPaths[$folderId],
                'current_version' => $version,
                'size_formatted' => $this->readableSize($sizeBytes),
                'urls' => [
                    'preview' => route('documents.preview', $documentId),
                    'download' => route('documents.download', $documentId),
                    'history' => $isReader ? null : route('documents.versions.index', $documentId),
                ],
            ];
        }

        return $index;
    }
}
