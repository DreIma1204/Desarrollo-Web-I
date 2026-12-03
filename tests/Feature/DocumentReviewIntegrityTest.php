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

class DocumentReviewIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_reader_sees_and_gets_the_latest_version_without_review_approval(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $administrator = User::factory()->create(['role' => UserRole::Administrador]);
        $reader = User::factory()->create(['role' => UserRole::Lector]);
        [$document, $versions] = $this->createDocument($editor, [
            ['filename' => 'reviewed.txt', 'contents' => 'reviewed content', 'status' => 'Revisada'],
            [
                'filename' => 'draft.txt',
                'contents' => 'draft content',
                'status' => 'Pendiente',
                'review_comment' => 'Se puede consultar mientras se revisa',
            ],
        ]);
        [$versionOne, $versionTwo] = $versions;

        $this->actingAs($reader)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee($document->title)
            ->assertSee('v2')
            ->assertSee('draft.txt')
            ->assertSee('Se puede consultar mientras se revisa')
            ->assertSee('Pendiente');
        $draftSearch = $this->get(route('documents.index', ['q' => 'draft.txt']))
            ->assertOk();
        $visibleHtml = preg_replace(
            '/<script type="application\/json" id="document-search-index">.*?<\/script>/s',
            '',
            $draftSearch->getContent()
        );
        $this->assertIsString($visibleHtml);
        $this->assertStringContainsString($document->title, $visibleHtml);

        $this->get(route('documents.versions.index', $document))
            ->assertOk()
            ->assertSee('Historial de versiones')
            ->assertSee('reviewed.txt')
            ->assertSee('draft.txt')
            ->assertSee('Se puede consultar mientras se revisa')
            ->assertSee('Revisada')
            ->assertSee('Pendiente');
        $download = $this->get(route('documents.download', $document))->assertDownload('draft.txt');
        $this->assertSame('draft content', file_get_contents($download->baseResponse->getFile()->getPathname()));
        $this->get(route('documents.preview', $document))
            ->assertOk()
            ->assertSee('draft content');
        $this->get(route('documents.versions.download', [$document, $versionOne]))
            ->assertDownload('reviewed.txt');
        $this->get(route('documents.versions.download', [$document, $versionTwo]))
            ->assertDownload('draft.txt');
        $this->get(route('documents.versions.preview', [$document, $versionTwo]))
            ->assertOk()
            ->assertSee('draft content');
        $this->get(route('documents.versions.preview', [$document, $versionOne]))
            ->assertOk()
            ->assertSee('reviewed content');

        $this->actingAs($administrator)
            ->post(route('documents.versions.review', [$document, $versionTwo]), [
                'review_status' => 'Revisada',
                'review_comment' => 'Revisión completada',
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $administrator->id,
            'action' => 'review_document_version',
            'target_id' => $versionTwo->id,
        ]);

        $this->actingAs($reader)
            ->get(route('documents.versions.index', $document))
            ->assertOk()
            ->assertSee('draft.txt')
            ->assertSee('reviewed.txt')
            ->assertSee('Revisión completada');
        $download = $this->get(route('documents.download', $document))->assertDownload('draft.txt');
        $this->assertSame('draft content', file_get_contents($download->baseResponse->getFile()->getPathname()));
        $this->get(route('documents.versions.download', [$document, $versionOne]))
            ->assertDownload('reviewed.txt');
        $this->get(route('documents.versions.preview', [$document, $versionOne]))
            ->assertOk()
            ->assertSee('reviewed content');
    }

    public function test_reader_can_open_a_document_whose_version_is_pending_review(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $reader = User::factory()->create(['role' => UserRole::Lector]);
        [$document] = $this->createDocument($editor, [
            ['filename' => 'pending.txt', 'contents' => 'not approved', 'status' => 'Pendiente'],
        ]);

        $this->actingAs($reader)
            ->get(route('documents.index'))
            ->assertOk()
            ->assertSee($document->title)
            ->assertSee('Pendiente');
        $this->get(route('documents.versions.index', $document))
            ->assertOk()
            ->assertSee('pending.txt');
        $this->get(route('documents.download', $document))
            ->assertDownload('pending.txt');
        $this->get(route('documents.preview', $document))
            ->assertOk()
            ->assertSee('not approved');
    }

    public function test_reviewer_and_administrator_can_review_but_reviewer_cannot_manage_files(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $reviewer = User::factory()->create(['role' => UserRole::Revisor]);
        $administrator = User::factory()->create(['role' => UserRole::Administrador]);
        $reader = User::factory()->create(['role' => UserRole::Lector]);
        [$document, $versions] = $this->createDocument($editor, [
            ['filename' => 'revision.txt', 'contents' => 'revision', 'status' => 'Pendiente'],
        ]);
        $version = $versions[0];

        $this->actingAs($administrator)
            ->get(route('documents.versions.index', $document))
            ->assertOk()
            ->assertSee('Guardar revisión')
            ->assertSee('Pendiente')
            ->assertSee('Revisada')
            ->assertSee('Con observaciones');

        $this->actingAs($reviewer)
            ->get(route('documents.versions.index', $document))
            ->assertOk()
            ->assertSee('Pendiente')
            ->assertSee('Guardar revisión')
            ->assertSee('Nota de revisión');

        foreach (['Pendiente', 'Revisada', 'Con observaciones'] as $status) {
            $comment = $status === 'Con observaciones' ? 'Falta documentación de respaldo' : null;
            $this->actingAs($reviewer)
                ->post(route('documents.versions.review', [$document, $version]), [
                    'review_status' => $status,
                    'review_comment' => $comment,
                ])
                ->assertRedirect();
            $this->assertDatabaseHas('document_versions', [
                'id' => $version->id,
                'review_status' => $status,
                'review_comment' => $comment,
                'reviewed_by' => $reviewer->id,
            ]);
        }
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $reviewer->id,
            'action' => 'review_document_version',
            'target_id' => $version->id,
            'description' => 'Cambió el estado de revisión de Documento de prueba v1: Revisada → Con observaciones. Comentario: Falta documentación de respaldo',
        ]);

        $this->actingAs($administrator)
            ->post(route('documents.versions.review', [$document, $version]), [
                'review_status' => 'Estado no válido',
            ])
            ->assertSessionHasErrors('review_status');
        $this->post(route('documents.versions.review', [$document, $version]), [
            'review_status' => 'Revisada',
            'review_comment' => 'Revisión del administrador',
        ])->assertRedirect();

        $this->actingAs($editor)
            ->get(route('documents.versions.index', $document))
            ->assertOk()
            ->assertDontSee('Guardar revisión');
        $this->actingAs($reader)
            ->get(route('documents.versions.index', $document))
            ->assertOk()
            ->assertDontSee('Guardar revisión');

        foreach ([$editor, $reader] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)
                ->post(route('documents.versions.review', [$document, $version]), [
                    'review_status' => 'Con observaciones',
                ])
                ->assertForbidden();
        }
        $this->assertDatabaseHas('document_versions', [
            'id' => $version->id,
            'review_status' => 'Revisada',
            'reviewed_by' => $administrator->id,
        ]);

        $this->actingAs($reviewer)
            ->post(route('folders.store'), ['name' => 'No autorizada'])
            ->assertForbidden();
        $this->post(route('documents.lock', $document))
            ->assertForbidden();
        $this->post(route('documents.store'), [
            'title' => 'No autorizado',
            'file' => UploadedFile::fake()->createWithContent('no-autorizado.txt', 'contenido'),
        ])->assertForbidden();
        $this->post(route('documents.versions.store', $document), [
            'file' => UploadedFile::fake()->createWithContent('nueva-version.txt', 'contenido'),
        ])->assertForbidden();
        $this->post(route('trash.documents.destroy', $document))
            ->assertForbidden();
        $folder = Folder::query()->create([
            'name' => 'Carpeta protegida',
            'created_by' => $editor->id,
        ]);
        $this->post(route('trash.folders.destroy', $folder))
            ->assertForbidden();
    }

    public function test_preview_serves_supported_files_and_escapes_text_fallbacks(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        [$textDocument] = $this->createDocument($editor, [
            ['filename' => 'readme.txt', 'contents' => 'preview body', 'status' => 'Revisada'],
        ]);

        $this->actingAs($editor)
            ->get(route('documents.preview', $textDocument))
            ->assertOk()
            ->assertSee('preview body');
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'preview_document',
            'target_id' => $textDocument->id,
        ]);

        foreach ([
            ['filename' => 'sample.pdf', 'contents' => "%PDF-1.4\n%preview\n"],
            ['filename' => 'sample.png', 'contents' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/r9sAAAAASUVORK5CYII=')],
        ] as $previewable) {
            [$document] = $this->createDocument($editor, [
                $previewable + ['status' => 'Revisada'],
            ]);
            $this->get(route('documents.preview', $document))
                ->assertOk()
                ->assertSee(route('documents.preview.file', $document), false);
            $this->get(route('documents.preview.file', $document))
                ->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff');
        }

        [$htmlDocument] = $this->createDocument($editor, [
            ['filename' => 'unsafe.html', 'contents' => '<html><script>alert(1)</script></html>', 'status' => 'Revisada'],
        ]);
        $this->get(route('documents.preview', $htmlDocument))
            ->assertOk()
            ->assertSee('Vista previa')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_docx_preview_renders_in_browser_and_serves_protected_original_binary(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $approvedContents = $this->createDocxContents('Contenido aprobado con formato');
        $pendingContents = $this->createDocxContents('Contenido pendiente');
        [$document, [$approvedVersion, $pendingVersion]] = $this->createDocument($editor, [
            ['filename' => 'contrato-aprobado.docx', 'contents' => $approvedContents, 'status' => 'Revisada'],
            ['filename' => 'contrato-pendiente.docx', 'contents' => $pendingContents, 'status' => 'Pendiente'],
        ]);

        $this->actingAs($editor)
            ->get(route('documents.preview', $document))
            ->assertOk()
            ->assertSee('docx-preview@0.3.6')
            ->assertSee('docx.renderAsync', false)
            ->assertSee('v2')
            ->assertDontSee('Contenido pendiente');

        $binaryResponse = $this->get(route('documents.preview.file', $document))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame(
            $pendingContents,
            file_get_contents($binaryResponse->baseResponse->getFile()->getPathname())
        );

        $this->get(route('documents.versions.preview.file', [$document, $approvedVersion]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        foreach ([UserRole::Revisor, UserRole::Administrador] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)
                ->get(route('documents.versions.preview.file', [$document, $approvedVersion]))
                ->assertOk();
        }

        $reader = User::factory()->create(['role' => UserRole::Lector]);
        $this->actingAs($reader)
            ->get(route('documents.preview', $document))
            ->assertOk()
            ->assertSee('v2')
            ->assertSee('contrato-pendiente.docx')
            ->assertDontSee('contrato-aprobado.docx');

        $readerPreview = $this->get(route('documents.preview.file', $document))->assertOk();
        $this->assertSame(
            $pendingContents,
            file_get_contents($readerPreview->baseResponse->getFile()->getPathname())
        );
        $this->get(route('documents.versions.preview.file', [$document, $pendingVersion]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        [$spreadsheet] = $this->createDocument($editor, [
            ['filename' => 'reporte.xlsx', 'contents' => 'spreadsheet', 'status' => 'Revisada'],
        ]);
        $this->actingAs($editor)
            ->get(route('documents.preview', $spreadsheet))
            ->assertOk()
            ->assertSee('Vista previa no disponible')
            ->assertSee(route('documents.download', $spreadsheet), false);
        $this->get(route('documents.preview.file', $spreadsheet))->assertStatus(415);
    }

    public function test_spreadsheet_preview_uses_sheetjs_and_preserves_csv_encodings_and_permissions(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $xlsxContents = $this->createZipContents([
            '[Content_Types].xml' => '<Types><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/></Types>',
            '_rels/.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Ventas" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
            'xl/worksheets/sheet1.xml' => '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="inlineStr"><is><t>Países</t></is></c><c r="B1" t="inlineStr"><is><t>Ventas</t></is></c></row></sheetData></worksheet>',
        ]);
        [$xlsx] = $this->createDocument($editor, [
            ['filename' => 'reporte.xlsx', 'contents' => $xlsxContents, 'status' => 'Revisada'],
        ]);

        $this->actingAs($editor)
            ->get(route('documents.preview', $xlsx))
            ->assertOk()
            ->assertSee('xlsx.full.min.js')
            ->assertSee("TextDecoder('utf-8'", false)
            ->assertSee("TextDecoder('windows-1252'", false)
            ->assertSee('cell.textContent', false);
        $xlsxResponse = $this->get(route('documents.preview.file', $xlsx))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertSame(
            $xlsxContents,
            file_get_contents($xlsxResponse->baseResponse->getFile()->getPathname())
        );

        $xlsContents = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 24);
        [$xls] = $this->createDocument($editor, [
            ['filename' => 'reporte-antiguo.xls', 'contents' => $xlsContents, 'status' => 'Revisada'],
        ]);
        $this->get(route('documents.preview', $xls))->assertOk()->assertSee('spreadsheet-stage');
        $this->get(route('documents.preview.file', $xls))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.ms-excel');

        $csvApproved = iconv('UTF-8', 'Windows-1252', "Países,México,Canadá\r\n");
        $csvPending = iconv('UTF-8', 'Windows-1252', "Países,Versión pendiente\r\n");
        $this->assertIsString($csvApproved);
        $this->assertIsString($csvPending);
        [$csv, [$approvedCsvVersion, $pendingCsvVersion]] = $this->createDocument($editor, [
            ['filename' => 'paises-aprobado.csv', 'contents' => $csvApproved, 'status' => 'Revisada'],
            ['filename' => 'paises-pendiente.csv', 'contents' => $csvPending, 'status' => 'Pendiente'],
        ]);
        $this->get(route('documents.preview', $csv))
            ->assertOk()
            ->assertSee("TextDecoder('windows-1252'", false);
        $csvResponse = $this->get(route('documents.preview.file', $csv))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=Windows-1252');
        $this->assertSame($csvPending, file_get_contents($csvResponse->baseResponse->getFile()->getPathname()));
        $approvedCsvResponse = $this->get(route('documents.versions.preview.file', [$csv, $approvedCsvVersion]))
            ->assertOk();
        $this->assertSame(
            $csvApproved,
            file_get_contents($approvedCsvResponse->baseResponse->getFile()->getPathname())
        );

        [$utf8CsvDocument] = $this->createDocument($editor, [
            ['filename' => 'paises-utf8.csv', 'contents' => "Países,México,Canadá\r\n", 'status' => 'Revisada'],
        ]);
        $this->get(route('documents.preview.file', $utf8CsvDocument))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $reader = User::factory()->create(['role' => UserRole::Lector]);
        $readerResponse = $this->actingAs($reader)
            ->get(route('documents.preview.file', $csv))
            ->assertOk();
        $this->assertSame($csvPending, file_get_contents($readerResponse->baseResponse->getFile()->getPathname()));
        $this->get(route('documents.versions.preview.file', [$csv, $pendingCsvVersion]))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=Windows-1252');
    }

    public function test_pptx_preview_shows_real_extension_and_suggests_pdf(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        [$presentation] = $this->createDocument($editor, [
            ['filename' => 'junta-directiva.pptx', 'contents' => "\x00\x01", 'status' => 'Revisada'],
        ]);

        $this->actingAs($editor)
            ->get(route('documents.preview', $presentation))
            ->assertOk()
            ->assertSee('junta-directiva.pptx')
            ->assertSee('.PPTX')
            ->assertSee('versión en PDF')
            ->assertDontSee('application/octet-stream')
            ->assertSee('Descargar original');
    }

    public function test_upload_hashes_files_and_rejects_identical_versions(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);

        $this->actingAs($editor)->post(route('documents.store'), [
            'title' => 'Hashable',
            'comment' => 'Carga inicial para comprobar hash',
            'file' => UploadedFile::fake()->createWithContent('v1.txt', 'identical bytes'),
        ])->assertRedirect();

        $document = Document::query()->firstOrFail();
        $version = $document->versions()->firstOrFail();
        $this->assertSame(hash('sha256', 'identical bytes'), $version->sha256);

        $this->post(route('documents.versions.store', $document), [
            'comment' => 'Reenvío del mismo contenido',
            'file' => UploadedFile::fake()->createWithContent('renamed.txt', 'identical bytes'),
        ])->assertSessionHasErrors('file');

        $this->assertSame(1, $document->versions()->count());
        $this->assertSame(1, $document->fresh()->current_version);
        $this->assertCount(1, Storage::disk('documents')->allFiles());
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'duplicate_version_rejected',
            'target_id' => $document->id,
        ]);
    }

    public function test_document_lock_expires_after_two_hours_and_can_be_reclaimed_or_released(): void
    {
        Storage::fake('documents');
        $firstEditor = User::factory()->create(['role' => UserRole::Editor]);
        $secondEditor = User::factory()->create(['role' => UserRole::Editor]);
        [$document] = $this->createDocument($firstEditor, [
            ['filename' => 'lock.txt', 'contents' => 'lock content', 'status' => 'Revisada'],
        ]);
        $this->actingAs($firstEditor)
            ->post(route('documents.lock', $document))
            ->assertRedirect();

        $lockedAt = $document->fresh()->locked_at;
        $this->travelTo($lockedAt->copy()->addHours(2));
        $this->actingAs($secondEditor)
            ->post(route('documents.lock', $document))
            ->assertStatus(409);

        $this->travelTo($lockedAt->copy()->addHours(2)->addSecond());
        $this->post(route('documents.lock', $document))
            ->assertRedirect();
        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'locked_by' => $secondEditor->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'expire_document_lock',
            'target_id' => $document->id,
        ]);

        $secondLockAt = $document->fresh()->locked_at;
        $this->travelTo($secondLockAt->copy()->addHours(2)->addSecond());
        $this->actingAs($firstEditor)
            ->post(route('documents.unlock', $document))
            ->assertRedirect();
        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'locked_by' => null,
            'locked_at' => null,
        ]);
    }

    public function test_reverse_proxy_forwarded_https_is_used_for_generated_form_urls(): void
    {
        config(['trustedproxy.proxies' => '127.0.0.1']);

        $this->get(route('login'), [
            'X-Forwarded-Host' => 'demo.trycloudflare.com',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Port' => '443',
        ])
            ->assertOk()
            ->assertSee('action="https://demo.trycloudflare.com/login"', false);
    }

    /**
     * @param  array<int, array{filename: string, contents: string, status: string, review_comment?: string}>  $versionData
     * @return array{Document, array<int, DocumentVersion>}
     */
    private function createDocument(User $creator, array $versionData): array
    {
        $firstPath = 'feature-'.uniqid().'-v1.txt';
        $lastVersion = $versionData[array_key_last($versionData)];
        $firstMimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($versionData[0]['contents']) ?: 'application/octet-stream';
        $document = Document::query()->create([
            'title' => 'Documento de prueba',
            'original_filename' => $versionData[0]['filename'],
            'mime_type' => $firstMimeType,
            'size_bytes' => strlen($versionData[0]['contents']),
            'storage_path' => $firstPath,
            'current_version' => count($versionData),
            'created_by' => $creator->id,
        ]);

        $versions = [];
        foreach ($versionData as $index => $attributes) {
            $versionNumber = $index + 1;
            $storagePath = $versionNumber === 1 ? $firstPath : 'feature-'.uniqid()."-v{$versionNumber}.txt";
            Storage::disk('documents')->put($storagePath, $attributes['contents']);
            $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($attributes['contents']) ?: 'application/octet-stream';
            $versions[] = $document->versions()->create([
                'version_number' => $versionNumber,
                'original_filename' => $attributes['filename'],
                'mime_type' => $mimeType,
                'size_bytes' => strlen($attributes['contents']),
                'storage_path' => $storagePath,
                'sha256' => hash('sha256', $attributes['contents']),
                'review_status' => $attributes['status'],
                'review_comment' => $attributes['review_comment'] ?? null,
                'created_by' => $creator->id,
            ]);
        }

        $last = $versions[array_key_last($versions)];
        $document->update([
            'original_filename' => $lastVersion['filename'],
            'mime_type' => $last->mime_type,
            'size_bytes' => $last->size_bytes,
            'storage_path' => $last->storage_path,
        ]);

        return [$document->fresh(), $versions];
    }

    /**
     * @param  array<string, string>  $entries
     */
    private function createZipContents(array $entries): string
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'office-preview-');
        $archive = new \ZipArchive;
        $this->assertSame(true, $archive->open($temporaryPath, \ZipArchive::OVERWRITE));
        foreach ($entries as $name => $contents) {
            $archive->addFromString($name, $contents);
        }
        $archive->close();

        $contents = file_get_contents($temporaryPath);
        unlink($temporaryPath);
        $this->assertIsString($contents);

        return $contents;
    }

    private function createDocxContents(string $text): string
    {
        return $this->createZipContents([
            '[Content_Types].xml' => '<Types><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>',
            'word/document.xml' => '<w:document xmlns:w="urn:word"><w:body><w:p><w:r><w:t>'.$text.'</w:t></w:r></w:p></w:body></w:document>',
        ]);
    }
}
