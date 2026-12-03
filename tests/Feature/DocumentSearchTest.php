<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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

    public function test_advanced_search_filters_by_extension_author_dates_and_combined_criteria(): void
    {
        $authorOne = User::factory()->create(['role' => UserRole::Editor, 'name' => 'Autora Uno']);
        $authorTwo = User::factory()->create(['role' => UserRole::Editor, 'name' => 'Autor Dos']);
        $reader = User::factory()->create(['role' => UserRole::Lector]);
        $folder = Folder::query()->create([
            'name' => 'Planes de trabajo',
            'created_by' => $authorOne->id,
        ]);
        $pdf = $this->createDocument(
            $authorOne,
            $folder,
            'Plan de ejecución',
            'plan-final.PDF',
            $authorOne,
            Carbon::parse('2026-10-10 09:00:00')
        );
        $docx = $this->createDocument(
            $authorOne,
            null,
            'Plan de riesgos',
            'riesgos.docx',
            $authorTwo,
            Carbon::parse('2026-10-11 23:59:59')
        );
        $jpg = $this->createDocument(
            $authorTwo,
            null,
            'Mapa del proceso',
            'mapa.jpg',
            $authorOne,
            Carbon::parse('2026-10-12 08:00:00')
        );
        $deleted = $this->createDocument(
            $authorOne,
            null,
            'Plan eliminado',
            'plan-archivado.pdf',
            $authorOne,
            Carbon::parse('2026-10-10 12:00:00')
        );
        $deleted->delete();

        $extensionResults = $this->actingAs($reader)
            ->get(route('documents.index', ['extension' => '.PDF']))
            ->assertOk();
        $extensionHtml = $this->visibleSearchResults($extensionResults->getContent());
        $this->assertStringContainsString($pdf->title, $extensionHtml);
        $this->assertStringNotContainsString($docx->title, $extensionHtml);
        $this->assertStringNotContainsString($deleted->title, $extensionHtml);
        $extensionResults->assertSee('value=".PDF"', false);

        $byAuthor = $this->get(route('documents.index', ['author_id' => $authorTwo->id]))
            ->assertOk()
            ->assertSee($docx->title)
            ->assertSee($jpg->title)
            ->assertSee('selected', false);
        $this->assertStringContainsString('value="'.$authorTwo->id.'" selected', $byAuthor->getContent());

        $dateResults = $this->get(route('documents.index', [
            'fecha_desde' => '2026-10-11',
            'fecha_hasta' => '2026-10-11',
        ]))->assertOk();
        $dateHtml = $this->visibleSearchResults($dateResults->getContent());
        $this->assertStringContainsString($docx->title, $dateHtml);
        $this->assertStringNotContainsString($pdf->title, $dateHtml);
        $this->assertStringNotContainsString($jpg->title, $dateHtml);

        $endDateResults = $this->get(route('documents.index', ['fecha_hasta' => '2026-10-11']))
            ->assertOk();
        $endDateHtml = $this->visibleSearchResults($endDateResults->getContent());
        $this->assertStringContainsString($pdf->title, $endDateHtml);
        $this->assertStringContainsString($docx->title, $endDateHtml);
        $this->assertStringNotContainsString($jpg->title, $endDateHtml);

        $startDateResults = $this->get(route('documents.index', ['fecha_desde' => '2026-10-12']))
            ->assertOk();
        $startDateHtml = $this->visibleSearchResults($startDateResults->getContent());
        $this->assertStringContainsString($jpg->title, $startDateHtml);
        $this->assertStringNotContainsString($docx->title, $startDateHtml);

        $combinedResults = $this->get(route('documents.index', [
            'q' => 'Plan',
            'extension' => 'pdf',
            'author_id' => $authorOne->id,
            'fecha_desde' => '2026-10-10',
            'fecha_hasta' => '2026-10-10',
        ]))->assertOk();
        $combinedHtml = $this->visibleSearchResults($combinedResults->getContent());
        $this->assertStringContainsString($pdf->title, $combinedHtml);
        $this->assertStringNotContainsString($docx->title, $combinedHtml);
        $this->assertStringNotContainsString($jpg->title, $combinedHtml);
        $this->assertStringNotContainsString($deleted->title, $combinedHtml);
        $combinedResults->assertSee('value="2026-10-10"', false);
    }

    public function test_live_search_returns_the_current_version_for_readers_and_reviewers(): void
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
            ->assertJsonPath('documents.0.filename', 'reporte-pendiente-privado.pdf')
            ->assertJsonPath('documents.0.version', 2)
            ->assertJsonPath('documents.0.location', $folder->name)
            ->assertJsonPath('documents.0.actions.history', route('documents.versions.index', $document))
            ->assertJsonPath('documents.0.review_status', 'Pendiente');

        $this->getJson(route('documents.live-search', ['q' => 'reporte-pendiente-privado']))
            ->assertOk()
            ->assertJsonPath('documents.0.filename', 'reporte-pendiente-privado.pdf');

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

    public function test_explorer_embeds_current_version_data_for_all_read_roles(): void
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
            ->assertSee('acta-privada-pendiente.pdf')
            ->assertSee('Actas \\/ 2026', false)
            ->assertSee('"current_version":2', false)
            ->assertSee($escapedHistoryUrl, false);

        $this->actingAs($reviewer)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee('acta-privada-pendiente.pdf')
            ->assertSee($escapedHistoryUrl, false);
    }

    private function createDocument(
        User $creator,
        ?Folder $folder,
        string $title,
        string $filename,
        ?User $versionAuthor = null,
        ?Carbon $uploadedAt = null
    ): Document {
        $uploadedAt ??= now();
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
        $version = $document->versions()->create([
            'version_number' => 1,
            'original_filename' => $filename,
            'mime_type' => 'application/pdf',
            'size_bytes' => 128,
            'storage_path' => str_replace(' ', '-', strtolower($filename)),
            'review_status' => 'Revisada',
            'created_by' => ($versionAuthor ?? $creator)->id,
        ]);
        DB::table('document_versions')
            ->where('id', $version->id)
            ->update(['created_at' => $uploadedAt, 'updated_at' => $uploadedAt]);

        return $document;
    }

    private function visibleSearchResults(string $html): string
    {
        $visibleHtml = preg_replace(
            '/<script type="application\/json" id="document-search-index">.*?<\/script>/s',
            '',
            $html
        );
        $this->assertIsString($visibleHtml);

        return $visibleHtml;
    }
}
