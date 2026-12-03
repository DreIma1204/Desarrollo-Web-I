<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FolderAccessService
{
    private const LEVELS = [
        'none' => 0,
        'read' => 1,
        'review' => 2,
        'edit' => 3,
    ];

    public function allows(User $user, ?Folder $folder, string $required = 'read'): bool
    {
        if ($user->isAdministrador()) {
            return true;
        }

        $minimum = self::LEVELS[$required] ?? self::LEVELS['read'];
        $role = $user->role->value;

        while ($folder) {
            $level = DB::table('folder_role_permissions')
                ->where('folder_id', $folder->id)
                ->where('role', $role)
                ->value('access_level');

            if ($level !== null) {
                return (self::LEVELS[$level] ?? 0) >= $minimum;
            }

            $folder = $folder->parent;
        }

        $default = match ($user->role) {
            UserRole::Editor => 'edit',
            UserRole::Revisor => 'review',
            UserRole::Lector => 'read',
            UserRole::Administrador => 'edit',
        };

        return self::LEVELS[$default] >= $minimum;
    }

    /**
     * @param  array<int, string|null>  $folderIds
     */
    public function allowsFolderId(User $user, ?int $folderId, string $required = 'read'): bool
    {
        $folder = $folderId === null ? null : Folder::query()->find($folderId);

        return ($folderId === null || $folder !== null) && $this->allows($user, $folder, $required);
    }
}
