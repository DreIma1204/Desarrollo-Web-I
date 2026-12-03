<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Services\ActivityLogger;
use App\Services\DocumentFileService;
use App\Services\FolderAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentApiController extends Controller
{
    public function index(Request $request, FolderAccessService $access, ActivityLogger $activityLogger): JsonResponse
    {
        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $documents = Document::query()
            ->where(fn ($query) => $query->whereNull('folder_id')->orWhereHas('folder'))
            ->with(['folder:id,name,parent_id', 'tags:id,name'])
            ->withCount('versions')
            ->orderBy('title')
            ->paginate((int) ($filters['per_page'] ?? 25));
        $visible = $documents->getCollection()
            ->filter(fn (Document $document) => $access->allows($request->user(), $document->folder, 'read'))
            ->values();
        $activityLogger->log('api_list_documents', 'Consultó la lista de documentos mediante la API v1.');
        $versionQueries = $visible->map(fn (Document $document) => [
            'document_id' => $document->id,
            'version_number' => $document->current_version,
        ]);
        $versionsQuery = DocumentVersion::query()->where(function ($query) use ($versionQueries) {
            foreach ($versionQueries as $pair) {
                $query->orWhere(fn ($versionQuery) => $versionQuery
                    ->where('document_id', $pair['document_id'])
                    ->where('version_number', $pair['version_number']));
            }
        });
        $versions = $versionQueries->isEmpty() ? collect() : $versionsQuery->get()->keyBy('document_id');
        $serialized = $visible->map(fn (Document $document) => $this->serialize(
            $document,
            $versions->get($document->id)
        ));
        return response()->json([
            'data' => $serialized->all(),
            'meta' => [
                'current_page' => $documents->currentPage(),
                'per_page' => $documents->perPage(),
                'returned' => $visible->count(),
            ],
        ]);
    }

    public function show(
        Request $request,
        Document $document,
        FolderAccessService $access,
        ActivityLogger $activityLogger
    ): JsonResponse {
        abort_if($document->folder_id !== null && $document->folder === null, 404);
        abort_unless($access->allows($request->user(), $document->folder, 'read'), 403);
        $version = $document->versions()->where('version_number', $document->current_version)->firstOrFail();
        $activityLogger->log('api_access_document', "Consultó {$document->title} mediante la API v1.", $document);

        return response()->json(['data' => $this->serialize($document->load(['folder:id,name', 'tags:id,name']), $version)]);
    }

    public function download(
        Request $request,
        Document $document,
        FolderAccessService $access,
        DocumentFileService $files,
        ActivityLogger $activityLogger
    ) {
        abort_if($document->folder_id !== null && $document->folder === null, 404);
        abort_unless($access->allows($request->user(), $document->folder, 'read'), 403);
        $version = $document->versions()->where('version_number', $document->current_version)->firstOrFail();
        $activityLogger->log('api_download_document', "Descargó {$document->title} mediante la API v1.", $document);

        return $files->download($version->storage_path, $version->original_filename);
    }

    private function serialize(Document $document, $version = null): array
    {
        $version ??= $document->versions()->where('version_number', $document->current_version)->first();

        return [
            'id' => $document->id,
            'title' => $document->title,
            'filename' => $document->original_filename,
            'folder' => $document->folder?->name,
            'version' => $document->current_version,
            'sha256' => $version?->sha256,
            'size_bytes' => $document->size_bytes,
            'tags' => $document->tags->pluck('name'),
            'download_url' => route('v1.documents.download', $document),
        ];
    }
}
