<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentShare;
use App\Services\ActivityLogger;
use App\Services\DocumentFileService;
use App\Services\FolderAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DocumentShareController extends Controller
{
    public function store(Request $request, Document $document, ActivityLogger $activityLogger): RedirectResponse
    {
        $data = $request->validate([
            'version_id' => ['nullable', 'integer'],
            'expires_at' => ['required', 'date', 'after:now', 'before_or_equal:'.now()->addDays(30)->toDateTimeString()],
        ]);
        $version = isset($data['version_id']) ? $document->versions()->findOrFail($data['version_id']) : null;
        $token = Str::random(64);

        DocumentShare::query()->create([
            'document_id' => $document->id,
            'document_version_id' => $version?->id,
            'created_by' => $request->user()->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => $data['expires_at'],
        ]);
        $activityLogger->log('create_document_share', "Generó un enlace temporal para {$document->title}.", $document);

        return back()
            ->with('share_url', route('shares.show', $token))
            ->with('status', 'Enlace temporal creado. Cópialo y compártelo antes de cerrar esta página.');
    }

    public function show(string $token, ActivityLogger $activityLogger): View
    {
        $share = $this->validShare($token);
        $document = $share->document;
        $version = $share->version ?? $document->versions()->where('version_number', $document->current_version)->firstOrFail();
        $activityLogger->log('access_document_share', "Abrió un enlace temporal de {$document->title}.", $document);

        return view('documents.shared', compact('document', 'share', 'version', 'token'));
    }

    public function download(string $token, DocumentFileService $files, ActivityLogger $activityLogger)
    {
        $share = $this->validShare($token);
        $version = $share->version ?? $share->document->versions()
            ->where('version_number', $share->document->current_version)->firstOrFail();
        $activityLogger->log('download_shared_document', "Descargó {$share->document->title} mediante enlace temporal.", $share->document);

        return $files->download($version->storage_path, $version->original_filename);
    }

    public function revoke(
        Request $request,
        Document $document,
        DocumentShare $share,
        ActivityLogger $activityLogger,
        FolderAccessService $access
    ): RedirectResponse {
        abort_unless((int) $share->document_id === (int) $document->id, 404);
        abort_unless(
            $access->allows($request->user(), $document->folder, 'edit'),
            403,
            'No tienes permiso para revocar enlaces de este documento.'
        );

        $share->update(['revoked_at' => now()]);
        $activityLogger->log('revoke_document_share', "Revocó un enlace temporal de {$document->title}.", $document);

        return back()->with('status', 'El enlace compartido fue revocado.');
    }

    private function validShare(string $token): DocumentShare
    {
        abort_unless(preg_match('/\A[A-Za-z0-9]{64}\z/', $token) === 1, 404);
        $share = DocumentShare::query()->with([
            'document' => fn ($query) => $query->withTrashed(),
            'version',
        ])
            ->where('token_hash', hash('sha256', $token))
            ->firstOrFail();
        abort_if($share->revoked_at || $share->expires_at->isPast() || $share->document->trashed(), 410);

        return $share;
    }
}
