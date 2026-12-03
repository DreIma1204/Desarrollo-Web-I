<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\ProjectBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Illuminate\View\View;

class BackupController extends Controller
{
    public function index(): View
    {
        return view('backups.index');
    }

    public function create(ProjectBackupService $backups, ActivityLogger $activityLogger)
    {
        $path = $backups->create();
        $activityLogger->log('create_project_backup', 'Generó un respaldo integral de la plataforma.');

        return response()->download($path, basename($path))->deleteFileAfterSend(true);
    }

    public function restore(Request $request, ProjectBackupService $backups, ActivityLogger $activityLogger): RedirectResponse
    {
        $data = $request->validate([
            'backup' => ['required', 'file', 'max:1048576', 'mimetypes:application/zip,application/x-zip-compressed'],
            'confirmation' => ['accepted'],
        ]);
        try {
            $restoredFiles = $backups->restore($data['backup']->getRealPath());
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['backup' => $exception->getMessage()]);
        }
        $activityLogger->log('restore_project_backup', "Restauró registros y archivos del respaldo; archivos copiados: {$restoredFiles}.");

        return back()->with('status', 'El respaldo se integró sin sobrescribir registros actuales ni archivos existentes.');
    }
}
