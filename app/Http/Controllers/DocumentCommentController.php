<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentComment;
use App\Models\DocumentVersion;
use App\Services\ActivityLogger;
use App\Services\DocumentNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DocumentCommentController extends Controller
{
    public function store(
        Request $request,
        Document $document,
        DocumentVersion $version,
        ActivityLogger $activityLogger,
        DocumentNotificationService $notifications
    ): RedirectResponse {
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:4000']]);
        $version = $document->versions()->findOrFail($version->id);
        $comment = DocumentComment::query()->create([
            'document_id' => $document->id,
            'document_version_id' => $version->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);
        $activityLogger->log('comment_document_version', "Comentó {$document->title} v{$version->version_number}.", $comment);

        $url = route('documents.versions.index', $document);
        $notifications->send(
            $notifications->mentionedUsers($data['body']),
            $request->user(),
            "Te mencionaron en {$document->title}",
            $data['body'],
            $url
        );

        return back()->with('status', 'El comentario quedó registrado.');
    }
}
