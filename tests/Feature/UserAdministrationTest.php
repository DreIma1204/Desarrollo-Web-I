<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_edit_a_user_without_changing_an_empty_password(): void
    {
        $administrator = User::factory()->create(['role' => UserRole::Administrador]);
        $user = User::factory()->create(['role' => UserRole::Lector]);
        $originalPassword = $user->password;

        $this->actingAs($administrator)
            ->get(route('users.edit', $user))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee('Nueva contraseña (opcional)');

        $this->put(route('users.update', $user), [
            'name' => 'Nombre actualizado',
            'email' => $user->email,
            'role' => UserRole::Revisor->value,
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertSame('Nombre actualizado', $user->name);
        $this->assertSame(UserRole::Revisor, $user->role);
        $this->assertSame($originalPassword, $user->password);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $administrator->id,
            'action' => 'edit_user',
            'target_id' => $user->id,
        ]);
    }

    public function test_administrator_can_change_password_and_email_uniqueness_ignores_the_current_user(): void
    {
        $administrator = User::factory()->create(['role' => UserRole::Administrador]);
        $user = User::factory()->create(['role' => UserRole::Editor]);
        $anotherUser = User::factory()->create();

        $this->actingAs($administrator)
            ->put(route('users.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'password' => 'NuevaClave123!',
                'password_confirmation' => 'NuevaClave123!',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertTrue(Hash::check('NuevaClave123!', $user->fresh()->password));

        $this->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $anotherUser->email,
            'role' => $user->role->value,
            'password' => '',
            'password_confirmation' => '',
        ])->assertSessionHasErrors('email');
    }

    public function test_administrator_can_deactivate_and_reactivate_accounts_and_inactive_accounts_cannot_login(): void
    {
        $administrator = User::factory()->create(['role' => UserRole::Administrador]);
        $user = User::factory()->create([
            'role' => UserRole::Lector,
            'password' => Hash::make('ValidPassword123!'),
        ]);

        $this->actingAs($administrator)
            ->patch(route('users.toggle-active', $user))
            ->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => false]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $administrator->id,
            'action' => 'deactivate_user',
            'target_id' => $user->id,
        ]);

        $inactiveResponse = $this->actingAs($user->fresh())->get(route('dashboard'));
        $inactiveResponse->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'ValidPassword123!',
        ])->assertSessionHasErrors('email');

        $this->actingAs($administrator)
            ->patch(route('users.toggle-active', $user))
            ->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => true]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $administrator->id,
            'action' => 'reactivate_user',
            'target_id' => $user->id,
        ]);

        Auth::logout();
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'ValidPassword123!',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_administrator_cannot_deactivate_self_or_remove_the_last_admin_role(): void
    {
        $administrator = User::factory()->create(['role' => UserRole::Administrador]);

        $this->actingAs($administrator)
            ->patch(route('users.toggle-active', $administrator))
            ->assertSessionHasErrors('is_active');
        $this->assertDatabaseHas('users', ['id' => $administrator->id, 'is_active' => true]);

        $this->put(route('users.update', $administrator), [
            'name' => $administrator->name,
            'email' => $administrator->email,
            'role' => UserRole::Editor->value,
            'password' => '',
            'password_confirmation' => '',
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseHas('users', [
            'id' => $administrator->id,
            'role' => UserRole::Administrador->value,
            'is_active' => true,
        ]);
    }

    public function test_user_administration_routes_are_exclusive_to_administrators(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $user = User::factory()->create();

        $this->actingAs($editor)
            ->get(route('users.index'))
            ->assertForbidden();
        $this->get(route('users.edit', $user))->assertForbidden();
        $this->put(route('users.update', $user), [
            'name' => 'Cambio prohibido',
            'email' => $user->email,
            'role' => UserRole::Lector->value,
        ])->assertForbidden();
        $this->patch(route('users.toggle-active', $user))->assertForbidden();
    }
}
