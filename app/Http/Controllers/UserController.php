<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->orderBy('name')
            ->get();

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        return view('users.create', [
            'roles' => UserRole::cases(),
        ]);
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user,
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(StoreUserRequest $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($activityLogger, $data) {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => $data['role'],
                'is_active' => true,
            ]);

            $activityLogger->log('create_user', "Creó al usuario {$user->name} con rol {$data['role']}.", $user);
        });

        return redirect()
            ->route('users.index')
            ->with('status', 'El usuario se creó correctamente y ya puede iniciar sesión.');
    }

    public function update(
        UpdateUserRequest $request,
        User $user,
        ActivityLogger $activityLogger
    ): RedirectResponse {
        $data = $request->validated();

        DB::transaction(function () use ($activityLogger, $data, $request, $user) {
            $activeAdministratorIds = $this->lockActiveAdministratorIds();
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if (
                $lockedUser->is_active
                && $lockedUser->isAdministrador()
                && $data['role'] !== UserRole::Administrador->value
                && count($activeAdministratorIds) <= 1
            ) {
                throw ValidationException::withMessages([
                    'role' => 'No se puede quitar el rol de Administrador al último administrador activo.',
                ]);
            }

            $changes = [];
            foreach (['name' => 'nombre', 'email' => 'correo electrónico', 'role' => 'rol'] as $field => $label) {
                $currentValue = $field === 'role'
                    ? $lockedUser->role->value
                    : $lockedUser->{$field};
                if ($currentValue !== $data[$field]) {
                    $changes[] = $label;
                }
            }

            $attributes = [
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role'],
            ];
            if (! empty($data['password'])) {
                $attributes['password'] = Hash::make($data['password']);
                $changes[] = 'contraseña';
            }

            $lockedUser->update($attributes);
            $changeSummary = $changes === [] ? 'sin cambios en los datos' : 'actualizó '.implode(', ', $changes);
            $activityLogger->log(
                'edit_user',
                "El administrador {$request->user()->name} {$changeSummary} del usuario {$lockedUser->name}.",
                $lockedUser
            );
        });

        return redirect()
            ->route('users.index')
            ->with('status', 'Los datos del usuario se actualizaron correctamente.');
    }

    public function toggleActive(
        Request $request,
        User $user,
        ActivityLogger $activityLogger
    ): RedirectResponse {
        DB::transaction(function () use ($activityLogger, $request, $user) {
            $activeAdministratorIds = $this->lockActiveAdministratorIds();
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($lockedUser->is_active && (int) $lockedUser->id === (int) $request->user()->id) {
                throw ValidationException::withMessages([
                    'is_active' => 'No puedes desactivar tu propia cuenta de administrador.',
                ]);
            }

            if (
                $lockedUser->is_active
                && $lockedUser->isAdministrador()
                && count($activeAdministratorIds) <= 1
            ) {
                throw ValidationException::withMessages([
                    'is_active' => 'No se puede desactivar al último administrador activo.',
                ]);
            }

            $lockedUser->update(['is_active' => ! $lockedUser->is_active]);
            $action = $lockedUser->is_active ? 'reactivate_user' : 'deactivate_user';
            $status = $lockedUser->is_active ? 'reactivó' : 'desactivó';
            $activityLogger->log(
                $action,
                "El administrador {$request->user()->name} {$status} la cuenta de {$lockedUser->name}.",
                $lockedUser
            );
        });

        return redirect()
            ->route('users.index')
            ->with('status', $user->fresh()->is_active
                ? 'La cuenta se reactivó correctamente.'
                : 'La cuenta se desactivó correctamente.');
    }

    /**
     * @return array<int, int>
     */
    private function lockActiveAdministratorIds(): array
    {
        return User::query()
            ->where('role', UserRole::Administrador->value)
            ->where('is_active', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
