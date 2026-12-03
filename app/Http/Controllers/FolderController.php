<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFolderRequest;
use App\Models\Folder;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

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
}
