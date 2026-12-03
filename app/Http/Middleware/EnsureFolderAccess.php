<?php

namespace App\Http\Middleware;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Folder;
use App\Services\FolderAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFolderAccess
{
    public function handle(Request $request, Closure $next, string $required = 'read'): Response
    {
        $folder = $request->route('folder');
        $document = $request->route('document');
        $version = $request->route('version');

        if ($folder !== null && ! $folder instanceof Folder) {
            $folder = Folder::query()->findOrFail($folder);
        }

        if ($document !== null && ! $document instanceof Document) {
            $document = Document::query()->findOrFail($document);
        }

        if ($document instanceof Document) {
            abort_if($document->folder_id !== null && $document->folder === null, 404);
            $folder = $document->folder;
        } elseif ($version instanceof DocumentVersion && $version->document) {
            abort_if($version->document->folder_id !== null && $version->document->folder === null, 404);
            $folder = $version->document->folder;
        } elseif ($folder === null) {
            $folderId = $request->query('folder', $request->input('folder_id', $request->input('parent_id')));
            if ($folderId !== null) {
                $folder = Folder::query()->findOrFail($folderId);
            }
        }

        abort_unless(app(FolderAccessService::class)->allows($request->user(), $folder, $required), 403);

        return $next($request);
    }
}
