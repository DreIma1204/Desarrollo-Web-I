<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
}
