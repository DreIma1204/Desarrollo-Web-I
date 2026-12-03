<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_create_folders_upload_and_download_a_private_file(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);

        $this->actingAs($editor)
            ->post(route('folders.store'), ['name' => 'Contratos'])
            ->assertRedirect(route('documents.index'));

        $folder = Folder::query()->where('name', 'Contratos')->firstOrFail();

        $this->post(route('documents.store'), [
            'folder_id' => $folder->id,
            'title' => 'Contrato de prueba',
            'file' => UploadedFile::fake()->createWithContent('contrato.txt', 'contenido privado'),
        ])->assertRedirect(route('documents.index', ['folder' => $folder->id]));

        $document = Document::query()->firstOrFail();
        $this->assertSame(1, $document->current_version);
        $this->assertDatabaseHas('document_versions', [
            'document_id' => $document->id,
            'version_number' => 1,
            'storage_path' => $document->storage_path,
            'review_status' => 'Pendiente',
            'sha256' => hash('sha256', 'contenido privado'),
        ]);
        Storage::disk('documents')->assertExists($document->storage_path);

        $download = $this->get(route('documents.download', $document))
            ->assertDownload('contrato.txt');
        $this->assertSame(
            'contenido privado',
            file_get_contents($download->baseResponse->getFile()->getPathname())
        );
    }

    public function test_new_versions_are_preserved_and_restoring_creates_a_new_version(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);

        $this->actingAs($editor)->post(route('documents.store'), [
            'title' => 'Manual',
            'file' => UploadedFile::fake()->createWithContent('manual-v1.txt', 'contenido v1'),
        ])->assertRedirect(route('documents.index'));

        $document = Document::query()->firstOrFail();
        $versionOne = $document->versions()->where('version_number', 1)->firstOrFail();
        $administrator = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($administrator)
            ->post(route('documents.versions.review', [$document, $versionOne]), [
                'review_status' => 'Aprobado',
                'review_comment' => 'Versión inicial aprobada',
            ])
            ->assertRedirect();

        $this->actingAs($editor);
        $this->post(route('documents.versions.store', $document), [
            'comment' => 'Actualización de contenido',
            'file' => UploadedFile::fake()->createWithContent('manual-v2.txt', 'contenido v2'),
        ])->assertRedirect(route('documents.index'));

        $document->refresh();
        $versionTwo = $document->versions()->where('version_number', 2)->firstOrFail();
        $this->assertSame(2, $document->current_version);
        $this->assertNotSame($versionOne->storage_path, $versionTwo->storage_path);
        Storage::disk('documents')->assertExists($versionOne->storage_path);
        Storage::disk('documents')->assertExists($versionTwo->storage_path);

        $reader = User::factory()->create(['role' => UserRole::Lector]);
        $this->actingAs($reader)
            ->get(route('documents.versions.index', $document))
            ->assertOk()
            ->assertSee('v1')
            ->assertDontSee('v2')
            ->assertDontSee('Aprobado')
            ->assertDontSee('Restaurar');
        $download = $this->get(route('documents.versions.download', [$document, $versionOne]))
            ->assertDownload('manual-v1.txt');
        $this->assertSame('contenido v1', file_get_contents($download->baseResponse->getFile()->getPathname()));
        $this->get(route('documents.versions.download', [$document, $versionTwo]))
            ->assertNotFound();

        $this->actingAs($administrator)
            ->post(route('documents.versions.review', [$document, $versionTwo]), [
                'review_status' => 'Aprobado',
                'review_comment' => 'Actualización aprobada',
            ])
            ->assertRedirect();
        $this->actingAs($reader)
            ->get(route('documents.versions.index', $document))
            ->assertOk()
            ->assertSee('v2')
            ->assertDontSee('v1');
        $download = $this->get(route('documents.download', $document))
            ->assertDownload('manual-v2.txt');
        $this->assertSame('contenido v2', file_get_contents($download->baseResponse->getFile()->getPathname()));

        $this->actingAs($editor)
            ->post(route('documents.versions.restore', [$document, $versionOne]))
            ->assertRedirect(route('documents.index'));

        $document->refresh();
        $versionThree = $document->versions()->where('version_number', 3)->firstOrFail();
        $this->assertSame(3, $document->current_version);
        $this->assertSame($versionOne->storage_path, $versionThree->storage_path);
        $this->assertSame('Restaurada desde v1', $versionThree->comment);
        $this->assertSame('Pendiente', $versionThree->review_status);
        $this->assertSame('manual-v1.txt', $document->original_filename);
        $this->assertSame(3, $document->versions()->count());
        $this->actingAs($reader)
            ->get(route('documents.versions.index', $document))
            ->assertOk()
            ->assertSee('v2')
            ->assertDontSee('v3');
    }

    public function test_document_lock_blocks_other_users_and_administrator_can_force_unlock(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $administrator = User::factory()->create(['role' => UserRole::Administrador]);
        $document = $this->createDocumentWithVersion($editor, 'poliza.txt', 'contenido v1');

        $this->actingAs($editor)
            ->post(route('documents.lock', $document))
            ->assertRedirect();
        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'locked_by' => $editor->id,
        ]);

        $this->actingAs($administrator)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee('Bloqueado por '.$editor->name)
            ->assertSee('Desbloquear');

        $this->actingAs($administrator)
            ->post(route('documents.versions.store', $document), [
                'file' => UploadedFile::fake()->createWithContent('poliza-v2.txt', 'contenido v2'),
            ])
            ->assertForbidden()
            ->assertSee('bloqueado por');

        $this->actingAs($editor)
            ->post(route('documents.versions.store', $document), [
                'file' => UploadedFile::fake()->createWithContent('poliza-v2.txt', 'contenido v2'),
            ])
            ->assertRedirect(route('documents.index'));
        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'current_version' => 2,
            'locked_by' => null,
            'locked_at' => null,
        ]);

        $this->post(route('documents.lock', $document))->assertRedirect();
        $this->actingAs($administrator)
            ->post(route('documents.unlock', $document))
            ->assertRedirect();
        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'locked_by' => null,
            'locked_at' => null,
        ]);

        $this->actingAs($administrator)
            ->post(route('documents.versions.store', $document), [
                'file' => UploadedFile::fake()->createWithContent('poliza-v3.txt', 'contenido v3'),
            ])
            ->assertRedirect(route('documents.index'));

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'current_version' => 3,
            'locked_by' => null,
        ]);
        $this->assertSame(3, DocumentVersion::query()->where('document_id', $document->id)->count());
    }

    public function test_read_only_roles_can_browse_and_download_but_cannot_create_or_upload(): void
    {
        Storage::fake('documents');
        $folder = Folder::query()->create([
            'name' => 'Público',
            'created_by' => User::factory()->create(['role' => UserRole::Administrador])->id,
        ]);
        $document = Document::query()->create([
            'folder_id' => $folder->id,
            'title' => 'Documento público',
            'original_filename' => 'publico.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 8,
            'storage_path' => 'publico.txt',
            'created_by' => $folder->created_by,
        ]);
        $document->versions()->create([
            'version_number' => 1,
            'original_filename' => 'publico.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 10,
            'storage_path' => 'publico.txt',
            'review_status' => 'Aprobado',
            'created_by' => $folder->created_by,
        ]);
        Storage::disk('documents')->put($document->storage_path, 'contenido');
        $reader = User::factory()->create(['role' => UserRole::Lector]);
        $reviewer = User::factory()->create(['role' => UserRole::Revisor]);

        $this->actingAs($reader)
            ->get(route('documents.download', $document))
            ->assertDownload('publico.txt');

        foreach ([$reader, $reviewer] as $user) {
            $this->actingAs($user)
                ->get(route('documents.index'))
                ->assertOk()
                ->assertSee('Público')
                ->assertDontSee('Crear carpeta')
                ->assertDontSee('Subir archivo');

            $this->post(route('folders.store'), ['name' => 'No permitido'])
                ->assertForbidden();

            $this->post(route('documents.store'), [
                'title' => 'No permitido',
                'file' => UploadedFile::fake()->create('archivo.txt'),
            ])->assertForbidden();
        }
    }

    public function test_document_browsing_and_download_require_an_active_authenticated_session(): void
    {
        Storage::fake('documents');

        $this->get(route('documents.index'))->assertRedirect(route('login'));
        $this->get(route('documents.download', 1))->assertRedirect(route('login'));
        $this->get(route('documents.preview.file', 1))->assertRedirect(route('login'));
        $this->get(route('documents.versions.preview.file', [1, 1]))->assertRedirect(route('login'));

        $inactiveUser = User::factory()->create([
            'role' => UserRole::Lector,
            'is_active' => false,
        ]);

        $this->actingAs($inactiveUser)
            ->get(route('documents.index'))
            ->assertRedirect(route('login'));
        $this->get(route('documents.preview.file', 1))
            ->assertRedirect(route('login'));
    }

    private function createDocumentWithVersion(User $creator, string $filename, string $contents): Document
    {
        $storagePath = 'test-'.uniqid().'.txt';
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
            'review_status' => 'Aprobado',
            'created_by' => $creator->id,
        ]);

        return $document;
    }
}
