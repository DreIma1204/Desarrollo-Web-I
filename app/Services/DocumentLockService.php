<?php

namespace App\Services;

use App\Models\Document;

class DocumentLockService
{
    public const EXPIRATION_HOURS = 2;

    public function expireIfStale(Document $document, ActivityLogger $activityLogger): bool
    {
        if (! $document->isLockExpired()) {
            return false;
        }

        $previousOwner = $document->lockedBy()->value('name') ?? 'usuario eliminado';
        $document->update([
            'locked_by' => null,
            'locked_at' => null,
        ]);

        $activityLogger->log(
            'expire_document_lock',
            "Liberó automáticamente el bloqueo vencido del documento {$document->title} (bloqueado por {$previousOwner}).",
            $document
        );

        return true;
    }
}
