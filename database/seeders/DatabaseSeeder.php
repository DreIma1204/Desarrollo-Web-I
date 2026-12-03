<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Ana Administradora',
                'email' => 'admin@controlador.test',
                'password' => Hash::make('Admin123!'),
                'role' => UserRole::Administrador,
                'is_active' => true,
            ],
            [
                'name' => 'Elena Editora',
                'email' => 'editor@controlador.test',
                'password' => Hash::make('Editor123!'),
                'role' => UserRole::Editor,
                'is_active' => true,
            ],
            [
                'name' => 'Ricardo Revisor',
                'email' => 'revisor@controlador.test',
                'password' => Hash::make('Revisor123!'),
                'role' => UserRole::Revisor,
                'is_active' => true,
            ],
            [
                'name' => 'Laura Lectora',
                'email' => 'lector@controlador.test',
                'password' => Hash::make('Lector123!'),
                'role' => UserRole::Lector,
                'is_active' => true,
            ],
        ];

        foreach ($users as $user) {
            User::query()->updateOrCreate(
                ['email' => $user['email']],
                $user
            );
        }
    }
}
