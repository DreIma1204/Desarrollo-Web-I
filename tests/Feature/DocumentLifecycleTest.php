<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_rename_and_move_documents_and_activity_is_logged(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $source = $this->createFolder($editor, 'Origen');
        $destination = $this->createFolder($editor, 'Destino');
        $document = $this->createDocument($editor, $source, 'Informe', 'informe.txt');
        $version = $document->versions()->firstOrFail();
        Storage::disk('documents')->put($version->storage_path, 'contenido');

        $this->actingAs($editor)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee('Organizar')
            ->assertSee('Mover carpeta');
        $this->get(route('documents.index', ['folder' => $source->id]))
            ->assertOk()
            ->assertSee('Mover documento');

        $this->actingAs($editor)
            ->patch(route('documents.rename', $document), ['title' => 'Informe anual'])
            ->assertRedirect();
        $this->assertSame('Informe anual', $document->fresh()->title);
        $this->assertSame('informe.txt', $version->fresh()->original_filename);
        Storage::disk('documents')->assertExists($version->storage_path);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $editor->id,
            'action' => 'rename_document',
            'target_id' => $document->id,
        ]);

        $this->patch(route('documents.move', $document), ['folder_id' => $destination->id])
            ->assertRedirect(route('documents.index', ['folder' => $destination->id]));
        $this->assertSame($destination->id, $document->fresh()->folder_id);

        $this->patch(route('documents.move', $document), ['folder_id' => null])
            ->assertRedirect(route('documents.index'));
        $this->assertNull($document->fresh()->folder_id);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $editor->id,
            'action' => 'move_document',
            'target_id' => $document->id,
        ]);
    }

    public function test_document_rename_and_move_are_forbidden_for_read_only_roles_and_when_locked_by_another_user(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $reader = User::factory()->create(['role' => UserRole::Lector]);
        $reviewer = User::factory()->create(['role' => UserRole::Revisor]);
        $document = $this->createDocument($editor, null, 'Informe', 'informe.txt');

        foreach ([$reader, $reviewer] as $user) {
            $this->actingAs($user)
                ->patch(route('documents.rename', $document), ['title' => 'No autorizado'])
                ->assertForbidden();
            $this->patch(route('documents.move', $document), ['folder_id' => null])
                ->assertForbidden();
        }

        $this->actingAs($editor)
            ->post(route('documents.lock', $document))
            ->assertRedirect();
        $anotherEditor = User::factory()->create(['role' => UserRole::Editor]);
        $this->actingAs($anotherEditor)
            ->patch(route('documents.rename', $document), ['title' => 'Bloqueado'])
            ->assertForbidden();
        $this->patch(route('documents.move', $document), ['folder_id' => null])
            ->assertForbidden();
        $this->assertSame('Informe', $document->fresh()->title);
    }

    public function test_editor_can_rename_and_move_folders_to_parent_or_root_with_activity_logs(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $parent = $this->createFolder($editor, 'Principal');
        $destination = $this->createFolder($editor, 'Archivo');
        $folder = $this->createFolder($editor, 'Borrador', $parent);

        $this->actingAs($editor)
            ->patch(route('folders.rename', $folder), ['name' => 'Final'])
            ->assertRedirect();
        $this->assertSame('Final', $folder->fresh()->name);

        $this->patch(route('folders.move', $folder), ['parent_id' => $destination->id])
            ->assertRedirect(route('documents.index', ['folder' => $destination->id]));
        $this->assertSame($destination->id, $folder->fresh()->parent_id);

        $this->patch(route('folders.move', $folder), ['parent_id' => null])
            ->assertRedirect(route('documents.index'));
        $this->assertNull($folder->fresh()->parent_id);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $editor->id,
            'action' => 'rename_folder',
            'target_id' => $folder->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $editor->id,
            'action' => 'move_folder',
            'target_id' => $folder->id,
        ]);
    }

    public function test_folder_moves_reject_self_descendants_and_trashed_destinations(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $parent = $this->createFolder($editor, 'Padre');
        $child = $this->createFolder($editor, 'Hija', $parent);
        $grandchild = $this->createFolder($editor, 'Nieta', $child);
        $trashed = $this->createFolder($editor, 'Papelera');
        $trashed->delete();

        $this->actingAs($editor)
            ->patch(route('folders.move', $parent), ['parent_id' => $parent->id])
            ->assertSessionHasErrors('parent_id');
        $this->patch(route('folders.move', $parent), ['parent_id' => $grandchild->id])
            ->assertSessionHasErrors('parent_id');
        $this->patch(route('folders.move', $child), ['parent_id' => $grandchild->id])
            ->assertSessionHasErrors('parent_id');
        $this->patch(route('folders.move', $child), ['parent_id' => $trashed->id])
            ->assertSessionHasErrors('parent_id');

        $this->assertSame($parent->id, $child->fresh()->parent_id);
        $this->assertSame($child->id, $grandchild->fresh()->parent_id);
    }

    public function test_read_only_roles_cannot_rename_or_move_folders(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $folder = $this->createFolder($editor, 'Solo lectura');

        foreach ([
            User::factory()->create(['role' => UserRole::Lector]),
            User::factory()->create(['role' => UserRole::Revisor]),
        ] as $user) {
            $this->actingAs($user)
                ->patch(route('folders.rename', $folder), ['name' => 'No autorizado'])
                ->assertForbidden();
            $this->patch(route('folders.move', $folder), ['parent_id' => null])
                ->assertForbidden();
        }
    }

    public function test_initial_version_comment_is_optional_and_new_version_comment_is_required(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);

        $this->actingAs($editor)
            ->post(route('documents.store'), [
                'title' => 'Manual',
                'file' => UploadedFile::fake()->createWithContent('manual-v1.txt', 'versión inicial'),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $document = Document::query()->firstOrFail();
        $this->assertSame('Versión inicial', $document->versions()->firstOrFail()->comment);
        $this->get(route('documents.index'))
            ->assertOk()
            ->assertDontSee('¿Qué cambió en esta versión? (Obligatorio)');
        $this->get(route('documents.versions.index', $document))
            ->assertOk()
            ->assertSee('¿Qué cambió en esta versión? (Obligatorio)');

        $this->post(route('documents.versions.store', $document), [
            'file' => UploadedFile::fake()->createWithContent('manual-v2.txt', 'versión actualizada'),
        ])->assertSessionHasErrors('comment');
        $this->post(route('documents.versions.store', $document), [
            'comment' => 'Actualización de capítulos',
            'file' => UploadedFile::fake()->createWithContent('manual-v2.txt', 'versión actualizada'),
        ])->assertRedirect();

        $this->assertDatabaseHas('document_versions', [
            'document_id' => $document->id,
            'version_number' => 2,
            'comment' => 'Actualización de capítulos',
        ]);
    }

    public function test_upload_size_limit_comes_from_configuration_for_initial_and_new_versions(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        config(['filesystems.max_upload_size_kb' => 2]);

        $this->actingAs($editor)
            ->post(route('documents.store'), [
                'title' => 'Archivo de prueba',
                'comment' => 'Carga dentro del límite',
                'file' => UploadedFile::fake()->create('dentro.txt', 2),
            ])
            ->assertRedirect();
        $document = Document::query()->firstOrFail();

        config(['filesystems.max_upload_size_kb' => 1]);
        $this->post(route('documents.versions.store', $document), [
            'comment' => 'Carga que supera el límite',
            'file' => UploadedFile::fake()->create('grande.txt', 2),
        ])->assertSessionHasErrors('file');
        $this->assertSame(1, $document->versions()->count());
    }

    public function test_disallowed_upload_extensions_are_rejected_for_documents_and_new_versions(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);

        $this->actingAs($editor)
            ->post(route('documents.store'), [
                'title' => 'Archivo no permitido',
                'file' => UploadedFile::fake()->createWithContent('malware.exe', 'contenido ejecutable'),
            ])
            ->assertSessionHasErrors('file');
        $this->assertDatabaseCount('documents', 0);

        $this->post(route('documents.store'), [
            'title' => 'Documento válido',
            'file' => UploadedFile::fake()->createWithContent('documento.txt', 'contenido válido'),
        ])->assertRedirect();
        $document = Document::query()->firstOrFail();

        $this->post(route('documents.versions.store', $document), [
            'comment' => 'Cambio de prueba',
            'file' => UploadedFile::fake()->createWithContent('malware.exe', 'contenido ejecutable'),
        ])->assertSessionHasErrors('file');

        $this->assertSame(1, $document->versions()->count());
    }

    public function test_document_version_metadata_is_immutable_but_review_fields_can_change(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $reviewer = User::factory()->create(['role' => UserRole::Revisor]);
        $document = $this->createDocument($editor, null, 'Manual', 'manual.txt');
        $version = $document->versions()->firstOrFail();

        $version->update([
            'review_status' => 'Revisada',
            'review_comment' => 'Revisión completada',
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);
        $this->assertSame('Revisada', $version->fresh()->review_status);

        $this->expectException(\LogicException::class);
        $version->update(['comment' => 'Comentario alterado']);
    }

    private function createFolder(User $creator, string $name, ?Folder $parent = null): Folder
    {
        return Folder::query()->create([
            'name' => $name,
            'parent_id' => $parent?->id,
            'created_by' => $creator->id,
        ]);
    }

    private function createDocument(User $creator, ?Folder $folder, string $title, string $filename): Document
    {
        $document = Document::query()->create([
            'folder_id' => $folder?->id,
            'title' => $title,
            'original_filename' => $filename,
            'mime_type' => 'text/plain',
            'size_bytes' => 8,
            'storage_path' => $filename,
            'current_version' => 1,
            'created_by' => $creator->id,
        ]);
        $document->versions()->create([
            'version_number' => 1,
            'original_filename' => $filename,
            'mime_type' => 'text/plain',
            'size_bytes' => 8,
            'storage_path' => $filename,
            'comment' => 'Carga inicial del archivo',
            'sha256' => hash('sha256', 'contenido'),
            'created_by' => $creator->id,
        ]);

        return $document;
    }
}
