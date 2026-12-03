<?php

namespace App\Http\Controllers;

use App\Http\Requests\MoveFolderRequest;
use App\Http\Requests\RenameFolderRequest;
use App\Http\Requests\StoreFolderRequest;
use App\Models\Folder;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FolderController extends Controller
{
    public function store(StoreFolderRequest $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($activityLogger, $data, $request) {
            if (! empty($data['parent_id'])) {
                Folder::query()->lockForUpdate()->findOrFail($data['parent_id']);
            }

            $folder = Folder::query()->create([
                'name' => $data['name'],
                'parent_id' => $data['parent_id'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $activityLogger->log('create_folder', "Creó la carpeta {$folder->name}.", $folder);
        });

        return redirect()
            ->route('documents.index', array_filter(['folder' => $data['parent_id'] ?? null]))
            ->with('status', 'La carpeta se creó correctamente.');
    }

    public function rename(
        RenameFolderRequest $request,
        Folder $folder,
        ActivityLogger $activityLogger
    ): RedirectResponse {
        $data = $request->validated();

        DB::transaction(function () use ($activityLogger, $data, $folder) {
            $lockedFolder = Folder::query()->lockForUpdate()->findOrFail($folder->id);
            $previousName = $lockedFolder->name;
            $lockedFolder->update(['name' => $data['name']]);
            $activityLogger->log(
                'rename_folder',
                "Renombró la carpeta {$previousName} a {$lockedFolder->name}.",
                $lockedFolder
            );
        });

        return back()->with('status', 'La carpeta se renombró correctamente.');
    }

    public function move(
        MoveFolderRequest $request,
        Folder $folder,
        ActivityLogger $activityLogger
    ): RedirectResponse {
        $data = $request->validated();
        $destinationId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;

        DB::transaction(function () use ($activityLogger, $destinationId, $folder) {
            $lockedFolder = Folder::query()->lockForUpdate()->findOrFail($folder->id);
            $parentId = $destinationId;
            $visited = [];
            $destinationName = 'Carpeta raíz';

            while ($parentId !== null) {
                $parentId = (int) $parentId;
                if ($parentId === (int) $lockedFolder->id) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'No puedes mover una carpeta dentro de sí misma o de una carpeta descendiente.',
                    ]);
                }
                if (isset($visited[$parentId])) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'No se puede mover la carpeta porque la jerarquía de destino contiene un ciclo.',
                    ]);
                }
                $visited[$parentId] = true;

                $parent = Folder::query()->lockForUpdate()->findOrFail($parentId);
                if ($parentId === $destinationId) {
                    $destinationName = $parent->name;
                }
                $parentId = $parent->parent_id;
            }

            $previousParent = $lockedFolder->parent_id === null
                ? 'Carpeta raíz'
                : (Folder::query()->find($lockedFolder->parent_id)?->name ?? 'Carpeta raíz');
            $lockedFolder->update(['parent_id' => $destinationId]);
            $activityLogger->log(
                'move_folder',
                "Movió la carpeta {$lockedFolder->name} de {$previousParent} a {$destinationName}.",
                $lockedFolder
            );
        });

        return redirect()
            ->route('documents.index', array_filter(['folder' => $destinationId]))
            ->with('status', 'La carpeta se movió correctamente.');
    }
}
