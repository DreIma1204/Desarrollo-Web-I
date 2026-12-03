<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Document;
use App\Services\ActivityLogger;
use App\Services\DocumentLockService;
use App\Services\DocumentNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class DocumentLockController extends Controller
{
    public function lock(
        Document $document,
        ActivityLogger $activityLogger,
        DocumentLockService $locks,
        DocumentNotificationService $notifications
    ): RedirectResponse {
        DB::transaction(function () use ($activityLogger, $document, $locks) {
            $lockedDocument = Document::query()->lockForUpdate()->findOrFail($document->id);
            $user = request()->user();
            $locks->expireIfStale($lockedDocument, $activityLogger);

            if ($lockedDocument->hasActiveLock() && (int) $lockedDocument->locked_by !== (int) $user->id) {
                $owner = $lockedDocument->lockedBy()->value('name') ?? 'otro usuario';

                abort(409, "El documento ya está bloqueado por {$owner}.");
            }

            if (! $lockedDocument->hasActiveLock()) {
                $lockedDocument->update([
                    'locked_by' => $user->id,
                    'locked_at' => now(),
                ]);

                $activityLogger->log('lock_document', "Bloqueó el documento {$lockedDocument->title} para edición.", $lockedDocument);
            }
        });
        $notifications->notifyRoles(
            [UserRole::Administrador, UserRole::Editor],
            request()->user(),
            'Documento bloqueado',
            "{$document->title} fue bloqueado para edición.",
            route('documents.versions.index', $document)
        );

        return back()->with('status', 'El documento quedó bloqueado para edición.');
    }

    public function unlock(
        Document $document,
        ActivityLogger $activityLogger,
        DocumentLockService $locks,
        DocumentNotificationService $notifications
    ): RedirectResponse {
        DB::transaction(function () use ($activityLogger, $document, $locks) {
            $lockedDocument = Document::query()->lockForUpdate()->findOrFail($document->id);
            $user = request()->user();
            $locks->expireIfStale($lockedDocument, $activityLogger);

            if ($lockedDocument->hasActiveLock()
                && (int) $lockedDocument->locked_by !== (int) $user->id
                && ! $user->isAdministrador()) {
                abort(403, 'Solo quien bloqueó el documento o un administrador puede desbloquearlo.');
            }

            $wasLocked = $lockedDocument->hasActiveLock();
            $previousOwner = $wasLocked ? $lockedDocument->lockedBy()->value('name') : null;

            $lockedDocument->update([
                'locked_by' => null,
                'locked_at' => null,
            ]);

            if ($wasLocked) {
                $activityLogger->log(
                    'unlock_document',
                    "Desbloqueó el documento {$lockedDocument->title}".($previousOwner ? " (bloqueado por {$previousOwner})" : '').'.',
                    $lockedDocument
                );
            }
        });
        $notifications->notifyRoles(
            [UserRole::Administrador, UserRole::Editor],
            request()->user(),
            'Documento desbloqueado',
            "{$document->title} fue desbloqueado.",
            route('documents.versions.index', $document)
        );

        return back()->with('status', 'El documento quedó desbloqueado.');
    }
}
