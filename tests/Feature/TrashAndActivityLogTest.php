<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TrashAndActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_trash_and_restore_a_folder_tree_without_losing_versions_or_files(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $root = Folder::query()->create([
            'name' => 'Proyectos',
            'created_by' => $editor->id,
        ]);
        $child = Folder::query()->create([
            'name' => '2026',
            'parent_id' => $root->id,
            'created_by' => $editor->id,
        ]);
        $document = $this->createDocumentWithVersion($editor, $child, 'plan.txt', 'versión original');
        $previouslyTrashedDocument = $this->createDocumentWithVersion($editor, $child, 'borrador.txt', 'borrador');
        $filePath = $document->storage_path;
        $previousTrashPath = $previouslyTrashedDocument->storage_path;

        $this->actingAs($editor)
            ->post(route('trash.documents.destroy', $previouslyTrashedDocument))
            ->assertRedirect();

        $this->post(route('trash.folders.destroy', $root))
            ->assertRedirect();

        $this->assertSoftDeleted('folders', ['id' => $root->id]);
        $this->assertSoftDeleted('folders', ['id' => $child->id]);
        $this->assertSoftDeleted('documents', ['id' => $document->id]);
        $this->assertDatabaseHas('document_versions', [
            'document_id' => $document->id,
            'version_number' => 1,
        ]);
        Storage::disk('documents')->assertExists($filePath);

        $this->get(route('trash.index'))
            ->assertOk()
            ->assertSee('Proyectos')
            ->assertSee('plan.txt');

        $this->post(route('trash.documents.restore', $document))
            ->assertForbidden();

        $otherEditor = User::factory()->create(['role' => UserRole::Editor]);
        $this->actingAs($otherEditor)
            ->post(route('trash.folders.restore', $root))
            ->assertForbidden();

        $this->actingAs($editor);
        $this->post(route('trash.folders.restore', $root))
            ->assertRedirect();

        $this->assertDatabaseHas('folders', ['id' => $root->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('folders', ['id' => $child->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('documents', ['id' => $document->id, 'deleted_at' => null]);
        $this->assertSoftDeleted('documents', ['id' => $previouslyTrashedDocument->id]);
        Storage::disk('documents')->assertExists($filePath);
        Storage::disk('documents')->assertExists($previousTrashPath);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'delete_folder',
            'target_id' => $root->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'restore_document',
            'target_id' => $document->id,
        ]);
    }

    public function test_administrator_can_force_delete_a_folder_and_its_documents_and_version_files(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $administrator = User::factory()->create(['role' => UserRole::Administrador]);
        $folder = Folder::query()->create([
            'name' => 'Confidencial',
            'created_by' => $editor->id,
        ]);
        $child = Folder::query()->create([
            'name' => 'Anexos',
            'parent_id' => $folder->id,
            'created_by' => $editor->id,
        ]);
        $document = $this->createDocumentWithVersion($editor, $child, 'informe-v1.txt', 'v1');
        $versionOnePath = $document->storage_path;
        $versionTwoPath = 'informe-v2.txt';
        Storage::disk('documents')->put($versionTwoPath, 'v2');
        $document->versions()->create([
            'version_number' => 2,
            'original_filename' => 'informe-v2.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 2,
            'storage_path' => $versionTwoPath,
            'created_by' => $editor->id,
        ]);
        $document->update([
            'current_version' => 2,
            'original_filename' => 'informe-v2.txt',
            'storage_path' => $versionTwoPath,
            'size_bytes' => 2,
        ]);

        $this->actingAs($editor)->post(route('trash.folders.destroy', $folder))->assertRedirect();
        $this->post(route('trash.folders.force-delete', $folder))->assertForbidden();

        $this->actingAs($administrator)
            ->post(route('trash.folders.force-delete', $folder))
            ->assertRedirect();

        $this->assertDatabaseMissing('folders', ['id' => $folder->id]);
        $this->assertDatabaseMissing('folders', ['id' => $child->id]);
        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
        $this->assertDatabaseMissing('document_versions', ['document_id' => $document->id]);
        Storage::disk('documents')->assertMissing([$versionOnePath, $versionTwoPath]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'force_delete_folder',
            'target_id' => $folder->id,
        ]);
    }

    public function test_document_soft_delete_can_be_restored_by_its_editor_then_force_deleted_by_admin(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $otherEditor = User::factory()->create(['role' => UserRole::Editor]);
        $administrator = User::factory()->create(['role' => UserRole::Administrador]);
        $document = $this->createDocumentWithVersion($editor, null, 'memo.txt', 'v1 content');
        $path = $document->storage_path;

        $this->actingAs($editor)->post(route('trash.documents.destroy', $document))->assertRedirect();
        $this->assertSoftDeleted('documents', ['id' => $document->id]);
        Storage::disk('documents')->assertExists($path);

        $this->actingAs($otherEditor)
            ->post(route('trash.documents.restore', $document))
            ->assertForbidden();
        $this->actingAs($editor)
            ->post(route('trash.documents.restore', $document))
            ->assertRedirect();
        $this->assertDatabaseHas('documents', ['id' => $document->id, 'deleted_at' => null]);

        $this->post(route('trash.documents.destroy', $document))->assertRedirect();
        $this->actingAs($administrator)
            ->post(route('trash.documents.force-delete', $document))
            ->assertRedirect();

        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
        $this->assertDatabaseMissing('document_versions', ['document_id' => $document->id]);
        Storage::disk('documents')->assertMissing($path);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'force_delete_document',
            'target_id' => $document->id,
        ]);
    }

    public function test_only_administrators_can_view_activity_logs_and_filter_by_action_and_user(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $reader = User::factory()->create(['role' => UserRole::Lector]);
        $administrator = User::factory()->create(['role' => UserRole::Administrador]);
        ActivityLog::query()->create([
            'user_id' => $editor->id,
            'action' => 'create_folder',
            'target_type' => Folder::class,
            'target_id' => 7,
            'description' => 'Creó la carpeta Contratos.',
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);
        ActivityLog::query()->create([
            'user_id' => $administrator->id,
            'action' => 'upload_document',
            'description' => 'Subió un documento.',
            'created_at' => now()->subMinute(),
        ]);

        $this->actingAs($editor)
            ->get(route('activity-logs.index'))
            ->assertForbidden();
        $this->actingAs($reader)
            ->get(route('trash.index'))
            ->assertForbidden();

        $this->actingAs($administrator)
            ->get(route('activity-logs.index', [
                'action' => 'create_folder',
                'user_id' => $editor->id,
            ]))
            ->assertOk()
            ->assertSee('Creó la carpeta Contratos.')
            ->assertDontSee('Subió un documento.');
    }

    public function test_key_segment_actions_are_written_to_the_activity_log(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $administrator = User::factory()->create(['role' => UserRole::Administrador]);

        $this->actingAs($editor)->post(route('folders.store'), ['name' => 'Auditoría'])
            ->assertRedirect();
        $this->post(route('documents.store'), [
            'title' => 'Política',
            'comment' => 'Carga inicial de política',
            'file' => UploadedFile::fake()->createWithContent('politica-v1.txt', 'v1'),
        ])->assertRedirect();

        $document = Document::query()->firstOrFail();
        $versionOne = $document->versions()->where('version_number', 1)->firstOrFail();
        $this->post(route('documents.lock', $document))->assertRedirect();
        $this->post(route('documents.unlock', $document))->assertRedirect();
        $this->post(route('documents.versions.store', $document), [
            'comment' => 'Actualización de política',
            'file' => UploadedFile::fake()->createWithContent('politica-v2.txt', 'v2'),
        ])->assertRedirect();
        $this->post(route('documents.versions.restore', [$document, $versionOne]))->assertRedirect();

        $this->actingAs($administrator)->post(route('users.store'), [
            'name' => 'Nuevo usuario',
            'email' => 'nuevo@controlador.test',
            'password' => 'Nuevo123!',
            'password_confirmation' => 'Nuevo123!',
            'role' => UserRole::Lector->value,
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('activity_logs', ['action' => 'create_folder', 'user_id' => $editor->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'upload_document', 'user_id' => $editor->id]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'upload_document',
            'target_type' => Document::class,
            'target_id' => $document->id,
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'lock_document', 'user_id' => $editor->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'unlock_document', 'user_id' => $editor->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'upload_version', 'user_id' => $editor->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'restore_version', 'user_id' => $editor->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'create_user', 'user_id' => $administrator->id]);
    }

    private function createDocumentWithVersion(User $creator, ?Folder $folder, string $filename, string $contents): Document
    {
        $storagePath = 'test-'.uniqid().'.txt';
        Storage::disk('documents')->put($storagePath, $contents);

        $document = Document::query()->create([
            'folder_id' => $folder?->id,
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
            'review_status' => 'Revisada',
            'created_by' => $creator->id,
        ]);

        return $document;
    }
}
