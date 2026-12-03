<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_matches_document_title_filename_and_folder_name(): void
    {
        $creator = User::factory()->create(['role' => UserRole::Editor]);
        $reader = User::factory()->create(['role' => UserRole::Lector]);
        $folder = Folder::query()->create([
            'name' => 'Finanzas 2026',
            'created_by' => $creator->id,
        ]);
        $document = $this->createDocument($creator, $folder, 'Informe trimestral', 'informe-final.pdf');

        $this->actingAs($reader)
            ->get(route('documents.index', ['q' => 'informe-final.pdf']))
            ->assertOk()
            ->assertSee($document->title)
            ->assertSee($document->original_filename)
            ->assertSee('Limpiar');

        $this->get(route('documents.index', ['q' => 'Informe trimestral']))
            ->assertOk()
            ->assertSee($document->title);

        $this->get(route('documents.index', ['q' => 'Finanzas 2026']))
            ->assertOk()
            ->assertSee($folder->name)
            ->assertSee($document->title);

        $this->get(route('documents.index', ['folder' => $folder->id]))
            ->assertOk()
            ->assertSee('Contenido de la carpeta')
            ->assertDontSee('Resultados de búsqueda');
    }

    public function test_search_never_returns_soft_deleted_documents_or_folders(): void
    {
        $creator = User::factory()->create(['role' => UserRole::Editor]);
        $reader = User::factory()->create(['role' => UserRole::Lector]);
        $activeFolder = Folder::query()->create([
            'name' => 'Legales',
            'created_by' => $creator->id,
        ]);
        $deletedFolder = Folder::query()->create([
            'name' => 'Contratos archivados',
            'created_by' => $creator->id,
        ]);
        $activeMatch = $this->createDocument($creator, $activeFolder, 'Contrato vigente', 'contrato-vigente.pdf');
        $deletedDocument = $this->createDocument($creator, null, 'Contrato eliminado', 'contrato-eliminado.pdf');
        $hiddenParentDocument = $this->createDocument($creator, $deletedFolder, 'Documento bajo carpeta eliminada', 'oculto.pdf');
        $deletedDocument->delete();
        $deletedFolder->delete();

        $response = $this->actingAs($reader)
            ->get(route('documents.index', ['q' => 'Contrato']))
            ->assertOk()
            ->assertSee($activeMatch->title)
            ->assertDontSee($deletedDocument->title)
            ->assertDontSee($deletedFolder->name)
            ->assertDontSee($hiddenParentDocument->title);

        $response->assertSee('name="q"', false);
    }

    public function test_live_search_returns_role_appropriate_actions_and_only_readers_approved_version_data(): void
    {
        $creator = User::factory()->create(['role' => UserRole::Editor]);
        $reader = User::factory()->create(['role' => UserRole::Lector]);
        $reviewer = User::factory()->create(['role' => UserRole::Revisor]);
        $folder = Folder::query()->create([
            'name' => 'Operaciones',
            'created_by' => $creator->id,
        ]);
        $document = $this->createDocument($creator, $folder, 'Reporte mensual', 'reporte-aprobado.pdf');
        DocumentVersion::query()->create([
            'document_id' => $document->id,
            'version_number' => 2,
            'original_filename' => 'reporte-pendiente-privado.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 512,
            'storage_path' => 'reporte-pendiente-privado.pdf',
            'review_status' => 'Pendiente',
            'created_by' => $creator->id,
        ]);
        $document->update([
            'original_filename' => 'reporte-pendiente-privado.pdf',
            'size_bytes' => 512,
            'current_version' => 2,
        ]);

        $this->actingAs($reader)
            ->getJson(route('documents.live-search', ['q' => 'Reporte mensual']))
            ->assertOk()
            ->assertJsonPath('documents.0.filename', 'reporte-aprobado.pdf')
            ->assertJsonPath('documents.0.version', 1)
            ->assertJsonPath('documents.0.location', $folder->name)
            ->assertJsonPath('documents.0.actions.history', null)
            ->assertJsonMissing(['filename' => 'reporte-pendiente-privado.pdf']);

        $this->getJson(route('documents.live-search', ['q' => 'reporte-pendiente-privado']))
            ->assertOk()
            ->assertJsonCount(0, 'documents');

        $this->actingAs($reviewer)
            ->getJson(route('documents.live-search', ['q' => 'reporte-pendiente-privado']))
            ->assertOk()
            ->assertJsonPath('documents.0.filename', 'reporte-pendiente-privado.pdf')
            ->assertJsonPath('documents.0.version', 2)
            ->assertJsonPath('documents.0.actions.history', route('documents.versions.index', $document));
    }

    public function test_live_search_excludes_soft_deleted_documents_and_documents_in_deleted_folders(): void
    {
        $creator = User::factory()->create(['role' => UserRole::Editor]);
        $reader = User::factory()->create(['role' => UserRole::Lector]);
        $deletedFolder = Folder::query()->create([
            'name' => 'Contratos archivados',
            'created_by' => $creator->id,
        ]);
        $activeDocument = $this->createDocument($creator, null, 'Contrato vigente', 'contrato-vigente.pdf');
        $deletedDocument = $this->createDocument($creator, null, 'Contrato eliminado', 'contrato-eliminado.pdf');
        $hiddenDocument = $this->createDocument($creator, $deletedFolder, 'Contrato oculto', 'contrato-oculto.pdf');
        $deletedFolder->delete();
        $deletedDocument->delete();

        $this->actingAs($reader)
            ->getJson(route('documents.live-search', ['q' => 'Contrato']))
            ->assertOk()
            ->assertJsonFragment(['title' => $activeDocument->title])
            ->assertJsonMissing(['title' => $deletedDocument->title])
            ->assertJsonMissing(['title' => $hiddenDocument->title]);
    }

    public function test_live_search_requires_an_authenticated_active_account(): void
    {
        $this->get(route('documents.live-search', ['q' => 'reporte']))
            ->assertRedirect(route('login'));

        $inactiveUser = User::factory()->create([
            'role' => UserRole::Lector,
            'is_active' => false,
        ]);

        $this->actingAs($inactiveUser)
            ->get(route('documents.live-search', ['q' => 'reporte']))
            ->assertRedirect(route('login'));
    }

    public function test_explorer_embeds_a_compact_index_filtered_for_the_current_role(): void
    {
        $creator = User::factory()->create(['role' => UserRole::Editor]);
        $reader = User::factory()->create(['role' => UserRole::Lector]);
        $reviewer = User::factory()->create(['role' => UserRole::Revisor]);
        $parent = Folder::query()->create([
            'name' => 'Actas',
            'created_by' => $creator->id,
        ]);
        $folder = Folder::query()->create([
            'name' => '2026',
            'parent_id' => $parent->id,
            'created_by' => $creator->id,
        ]);
        $document = $this->createDocument($creator, $folder, 'Acta anual', 'ACTA_2026_Final.pdf');
        DocumentVersion::query()->create([
            'document_id' => $document->id,
            'version_number' => 2,
            'original_filename' => 'acta-privada-pendiente.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 512,
            'storage_path' => 'acta-privada-pendiente.pdf',
            'review_status' => 'Pendiente',
            'created_by' => $creator->id,
        ]);
        $document->update([
            'original_filename' => 'acta-privada-pendiente.pdf',
            'size_bytes' => 512,
            'current_version' => 2,
        ]);
        $escapedHistoryUrl = str_replace('/', '\\/', route('documents.versions.index', $document));

        $this->actingAs($reader)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee('document-search-index', false)
            ->assertSee('ACTA_2026_Final.pdf')
            ->assertSee('Actas \\/ 2026', false)
            ->assertDontSee('acta-privada-pendiente.pdf')
            ->assertDontSee('"current_version":2', false)
            ->assertDontSee($escapedHistoryUrl, false);

        $this->actingAs($reviewer)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee('acta-privada-pendiente.pdf')
            ->assertSee($escapedHistoryUrl, false);
    }

    private function createDocument(User $creator, ?Folder $folder, string $title, string $filename): Document
    {
        $document = Document::query()->create([
            'folder_id' => $folder?->id,
            'title' => $title,
            'original_filename' => $filename,
            'mime_type' => 'application/pdf',
            'size_bytes' => 128,
            'storage_path' => str_replace(' ', '-', strtolower($filename)),
            'current_version' => 1,
            'created_by' => $creator->id,
        ]);
        $document->versions()->create([
            'version_number' => 1,
            'original_filename' => $filename,
            'mime_type' => 'application/pdf',
            'size_bytes' => 128,
            'storage_path' => str_replace(' ', '-', strtolower($filename)),
            'review_status' => 'Aprobado',
            'created_by' => $creator->id,
        ]);

        return $document;
    }
}
