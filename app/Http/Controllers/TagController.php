<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Folder;
use App\Services\ActivityLogger;
use App\Services\TaggingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TagController extends Controller
{
    public function document(
        Request $request,
        Document $document,
        TaggingService $tagging,
        ActivityLogger $activityLogger
    ): RedirectResponse {
        $data = $request->validate(['tags' => ['nullable', 'string', 'max:1000']]);
        $tagging->sync($document, $data['tags'] ?? null);
        $activityLogger->log('tag_document', "Actualizó etiquetas de {$document->title}.", $document);

        return back()->with('status', 'Las etiquetas del documento se actualizaron.');
    }

    public function folder(
        Request $request,
        Folder $folder,
        TaggingService $tagging,
        ActivityLogger $activityLogger
    ): RedirectResponse {
        $data = $request->validate(['tags' => ['nullable', 'string', 'max:1000']]);
        $tagging->sync($folder, $data['tags'] ?? null);
        $activityLogger->log('tag_folder', "Actualizó etiquetas de la carpeta {$folder->name}.", $folder);

        return back()->with('status', 'Las etiquetas de la carpeta se actualizaron.');
    }
}
