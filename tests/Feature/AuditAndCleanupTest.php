<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class AuditAndCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_login_is_logged_with_email_and_ip_without_the_password(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.24'])
            ->post(route('login.store'), [
                'email' => 'no-existe@controlador.test',
                'password' => 'NoGuardarEstaClave123!',
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'failed_login',
            'description' => 'Inicio de sesión rechazado para el correo no-existe@controlador.test.',
            'ip_address' => '203.0.113.24',
        ]);
        $this->assertDatabaseMissing('activity_logs', [
            'description' => 'NoGuardarEstaClave123!',
        ]);
    }

    public function test_login_denied_for_an_inactive_account_is_also_logged(): void
    {
        $user = User::factory()->create([
            'email' => 'inactivo@controlador.test',
            'is_active' => false,
            'password' => Hash::make('ClaveDePrueba123!'),
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.26'])
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'ClaveDePrueba123!',
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'failed_login',
            'description' => 'Inicio de sesión rechazado para el correo inactivo@controlador.test: cuenta desactivada.',
            'ip_address' => '203.0.113.26',
        ]);
    }

    public function test_forbidden_document_management_attempts_are_logged(): void
    {
        Storage::fake('documents');
        $reader = User::factory()->create(['role' => UserRole::Lector]);
        $document = $this->createDocument($reader, 'solo-lectura.txt', 'contenido');

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.25'])
            ->actingAs($reader)
            ->post(route('documents.store'))
            ->assertForbidden();

        $this->patch(route('documents.rename', $document), ['title' => 'Cambio no autorizado'])
            ->assertForbidden();
        $this->post(route('trash.documents.destroy', $document))
            ->assertForbidden();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $reader->id,
            'action' => 'unauthorized_document_action',
            'description' => 'Intento no autorizado de POST en la operación documents.store.',
            'ip_address' => '203.0.113.25',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $reader->id,
            'action' => 'unauthorized_document_action',
            'description' => 'Intento no autorizado de PATCH en la operación documents.rename.',
            'target_type' => Document::class,
            'target_id' => $document->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $reader->id,
            'action' => 'unauthorized_document_action',
            'description' => 'Intento no autorizado de POST en la operación trash.documents.destroy.',
            'target_type' => Document::class,
            'target_id' => $document->id,
        ]);
    }

    public function test_activity_logs_cannot_be_updated_or_deleted(): void
    {
        $log = ActivityLog::query()->create([
            'action' => 'test_event',
            'description' => 'Registro original',
            'created_at' => now(),
        ]);

        try {
            $log->update(['description' => 'Registro alterado']);
            $this->fail('Se esperaba impedir la modificación de la bitácora.');
        } catch (LogicException $exception) {
            $this->assertSame('Los registros de auditoría no se pueden modificar.', $exception->getMessage());
        }

        $this->assertDatabaseHas('activity_logs', [
            'id' => $log->id,
            'description' => 'Registro original',
        ]);

        try {
            $log->delete();
            $this->fail('Se esperaba impedir la eliminación de la bitácora.');
        } catch (LogicException $exception) {
            $this->assertSame('Los registros de auditoría no se pueden eliminar.', $exception->getMessage());
        }

        $this->assertDatabaseHas('activity_logs', [
            'id' => $log->id,
            'description' => 'Registro original',
        ]);
    }

    public function test_cleanup_purges_only_trash_older_than_configured_retention(): void
    {
        Storage::fake('documents');
        config(['filesystems.trash_retention_days' => 30]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $oldDocument = $this->createDocument($editor, 'antiguo.txt', 'contenido antiguo');
        $recentDocument = $this->createDocument($editor, 'reciente.txt', 'contenido reciente');
        $oldFilePath = $oldDocument->storage_path;
        $recentFilePath = $recentDocument->storage_path;
        $oldDocument->delete();
        $recentDocument->delete();
        Document::withTrashed()->whereKey($oldDocument->id)->update([
            'deleted_at' => now()->subDays(31),
        ]);
        Document::withTrashed()->whereKey($recentDocument->id)->update([
            'deleted_at' => now()->subDays(10),
        ]);

        $oldFolder = Folder::query()->create([
            'name' => 'Carpeta vencida',
            'created_by' => $editor->id,
        ]);
        $recentFolder = Folder::query()->create([
            'name' => 'Carpeta reciente',
            'created_by' => $editor->id,
        ]);
        $oldFolder->delete();
        $recentFolder->delete();
        Folder::withTrashed()->whereKey($oldFolder->id)->update([
            'deleted_at' => now()->subDays(31),
        ]);
        Folder::withTrashed()->whereKey($recentFolder->id)->update([
            'deleted_at' => now()->subDays(10),
        ]);

        $this->artisan('documents:cleanup')
            ->expectsOutput('Documentos purgados: 1; carpetas purgadas: 1; bloqueos liberados: 0.')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('documents', ['id' => $oldDocument->id]);
        $this->assertDatabaseHas('documents', ['id' => $recentDocument->id]);
        $this->assertDatabaseMissing('folders', ['id' => $oldFolder->id]);
        $this->assertDatabaseHas('folders', ['id' => $recentFolder->id]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'purge_trash_document',
            'target_id' => $oldDocument->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'purge_trash_folder',
            'target_id' => $oldFolder->id,
        ]);
        Storage::disk('documents')->assertMissing($oldFilePath);
        Storage::disk('documents')->assertExists($recentFilePath);
    }

    public function test_cleanup_releases_expired_document_locks_and_logs_the_action(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $document = $this->createDocument($editor, 'bloqueado.txt', 'contenido');
        $document->update([
            'locked_by' => $editor->id,
            'locked_at' => now()->subHours(3),
        ]);

        $this->artisan('documents:cleanup')->assertExitCode(0);

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'locked_by' => null,
            'locked_at' => null,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'expire_document_lock',
            'target_id' => $document->id,
        ]);
    }

    private function createDocument(User $creator, string $filename, string $contents): Document
    {
        $storagePath = uniqid('audit-cleanup-', true).'.txt';
        Storage::disk('documents')->put($storagePath, $contents);

        $document = Document::query()->create([
            'title' => pathinfo($filename, PATHINFO_FILENAME),
            'original_filename' => $filename,
            'mime_type' => 'text/plain',
            'size_bytes' => strlen($contents),
            'storage_path' => $storagePath,
            'current_version' => 1,
            'created_by' => $creator->id,
        ]);

        $document->versions()->create([
            'version_number' => 1,
            'original_filename' => $filename,
            'mime_type' => 'text/plain',
            'size_bytes' => strlen($contents),
            'storage_path' => $storagePath,
            'sha256' => hash('sha256', $contents),
            'created_by' => $creator->id,
        ]);

        return $document;
    }
}
