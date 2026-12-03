<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\Folder;
use App\Models\User;
use App\Services\ProjectBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PhaseRequirementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_configure_inherited_folder_access(): void
    {
        Storage::fake('documents');
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $reader = User::factory()->create(['role' => UserRole::Lector]);
        $folder = $this->createFolder($editor, 'Confidencial');
        $document = $this->createDocument($editor, $folder, 'Plan', 'plan.txt', 'texto privado');

        $this->actingAs($admin)->post(route('folders.permissions', $folder), [
            'permissions' => [
                UserRole::Lector->value => 'none',
                UserRole::Revisor->value => 'review',
            ],
        ])->assertRedirect();

        $this->actingAs($reader)->get(route('documents.download', $document))->assertForbidden();
        $this->actingAs($admin)->get(route('documents.download', $document))->assertDownload('plan.txt');
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'update_folder_permissions',
            'target_id' => $folder->id,
        ]);
    }

    public function test_tags_and_extractable_text_are_searchable_and_a_comment_mention_notifies_its_user(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $reviewer = User::factory()->create(['role' => UserRole::Revisor]);
        $mentioned = User::factory()->create([
            'role' => UserRole::Administrador,
            'name' => 'Marta Equipo',
            'email' => 'marta@example.test',
        ]);

        $this->actingAs($editor)->post(route('documents.store'), [
            'title' => 'Guía ACME',
            'file' => UploadedFile::fake()->createWithContent('guia.txt', 'palabra secreta contenido'),
        ])->assertRedirect();
        $document = Document::query()->firstOrFail();
        $version = $document->versions()->firstOrFail();
        $this->assertSame('Versión inicial', $version->comment);
        $this->assertSame('palabra secreta contenido', $version->content_text);

        $this->post(route('documents.tags', $document), ['tags' => 'Acme, Procedimiento'])->assertRedirect();
        $this->get(route('documents.index', ['q' => 'Procedimiento']))->assertOk()->assertSee('Guía ACME');
        $this->get(route('documents.index', ['q' => 'secreta']))->assertOk()->assertSee('Guía ACME');

        $this->actingAs($reviewer)->post(route('documents.versions.comments.store', [$document, $version]), [
            'body' => 'Revisado; @marta-equipo, valida la tabla.',
        ])->assertRedirect();

        $this->assertDatabaseHas('document_comments', [
            'document_version_id' => $version->id,
            'user_id' => $reviewer->id,
        ]);
        $this->assertTrue($mentioned->notifications()->where('data->title', 'like', '%mencionaron%')->exists());

        $this->actingAs($editor)->post(route('documents.store'), [
            'title' => 'CSV histórico',
            'file' => UploadedFile::fake()->createWithContent('paises.csv', "Pa\xEDses,M\xE9xico,Canad\xE1"),
        ])->assertRedirect();
        $this->assertSame(
            'Países,México,Canadá',
            Document::query()->where('title', 'CSV histórico')->firstOrFail()->versions()->firstOrFail()->content_text
        );
    }

    public function test_temporary_share_links_download_the_selected_version_and_can_be_revoked(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $document = $this->createDocument($editor, null, 'Contrato', 'contrato.txt', 'contenido');
        $version = $document->versions()->firstOrFail();

        $response = $this->actingAs($editor)->post(route('documents.shares.store', $document), [
            'version_id' => $version->id,
            'expires_at' => now()->addDay()->toDateTimeString(),
        ])->assertRedirect();
        $url = $response->getSession()->get('share_url');
        $this->assertIsString($url);
        $token = basename(parse_url($url, PHP_URL_PATH));

        $this->get(route('shares.show', $token))->assertOk()->assertSee('Contrato');
        $this->get(route('shares.download', $token))->assertDownload('contrato.txt');

        $share = DocumentShare::query()->firstOrFail();
        $this->actingAs($editor)
            ->post(route('documents.shares.revoke', [$document, $share]))
            ->assertRedirect();
        $this->get(route('shares.show', $token))->assertStatus(410);
    }

    public function test_expired_share_links_are_rejected(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $document = $this->createDocument($editor, null, 'Expira', 'expira.txt', 'contenido');
        $share = DocumentShare::query()->create([
            'document_id' => $document->id,
            'document_version_id' => $document->versions()->firstOrFail()->id,
            'created_by' => $editor->id,
            'token_hash' => hash('sha256', 'x'.str_repeat('y', 63)),
            'expires_at' => now()->subMinute(),
        ]);

        $this->get(route('shares.show', 'x'.str_repeat('y', 63)))->assertStatus(410);
    }

    public function test_editor_without_folder_edit_access_cannot_revoke_a_share_and_attempt_is_logged(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $folder = $this->createFolder($editor, 'Solo lectura');
        $document = $this->createDocument($editor, $folder, 'Contrato', 'contrato.txt', 'contenido');
        DB::table('folder_role_permissions')->insert([
            'folder_id' => $folder->id,
            'role' => UserRole::Editor->value,
            'access_level' => 'read',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($editor)->post(route('documents.shares.store', $document), [
            'expires_at' => now()->addDay()->toDateTimeString(),
        ])->assertRedirect();
        $share = DocumentShare::query()->firstOrFail();

        $this->post(route('documents.shares.revoke', [$document, $share]))
            ->assertForbidden();

        $this->assertNull($share->fresh()->revoked_at);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $editor->id,
            'action' => 'unauthorized_document_action',
            'target_type' => Document::class,
            'target_id' => $document->id,
            'description' => 'Intento no autorizado de POST en la operación documents.shares.revoke.',
        ]);
    }

    public function test_api_v1_uses_sanctum_and_returns_only_authorized_documents(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $reader = User::factory()->create(['role' => UserRole::Lector]);
        $folder = $this->createFolder($editor, 'Privado');
        $document = $this->createDocument($editor, $folder, 'Plan de trabajo', 'plan.txt', 'contenido');
        $token = $reader->createToken('feature test')->plainTextToken;

        $this->getJson('/api/v1/documents')->assertUnauthorized();
        $this->withToken($token)->getJson('/api/v1/documents')
            ->assertOk()
            ->assertJsonPath('meta.returned', 1)
            ->assertJsonPath('data.0.title', 'Plan de trabajo');

        $this->withToken($token)->getJson('/api/v1/documents/'.$document->id)->assertOk();
        $this->withToken($token)->get('/api/v1/documents/'.$document->id.'/download')->assertDownload('plan.txt');

        DB::table('folder_role_permissions')->updateOrInsert(
            ['folder_id' => $folder->id, 'role' => UserRole::Lector->value],
            ['access_level' => 'none', 'created_at' => now(), 'updated_at' => now()]
        );
        $this->withToken($token)->getJson('/api/v1/documents/'.$document->id)->assertForbidden();
    }

    public function test_login_throttle_is_cleared_after_a_successful_login(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Lector,
            'email' => 'throttle@example.test',
            'password' => bcrypt('correct-password'),
        ]);
        $key = md5('login'.$user->email.'|127.0.0.1');

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertRedirect();
        $this->assertSame(1, RateLimiter::attempts($key));

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'correct-password'])
            ->assertRedirect(route('dashboard'));
        $this->assertSame(0, RateLimiter::attempts($key));
    }

    public function test_admin_backup_can_restore_missing_database_rows_and_private_files(): void
    {
        Storage::fake('documents');
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $document = $this->createDocument($editor, null, 'Respaldo', 'respaldo.txt', 'datos respaldados');
        $service = app(ProjectBackupService::class);
        $backupPath = $service->create();
        $storagePath = $document->storage_path;
        $document->forceDelete();
        Storage::disk('documents')->delete($storagePath);

        $this->actingAs($editor)->get(route('backups.index'))->assertForbidden();
        $backupUpload = new UploadedFile($backupPath, 'respaldo.zip', 'application/zip', null, true);
        $this->actingAs($admin)->post(route('backups.restore'), [
            'backup' => $backupUpload,
            'confirmation' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('documents', ['id' => $document->id, 'title' => 'Respaldo']);
        Storage::disk('documents')->assertExists($storagePath);
        $this->post(route('backups.create'))->assertDownload();
        @unlink($backupPath);
    }

    private function createFolder(User $creator, string $name): Folder
    {
        return Folder::query()->create(['name' => $name, 'created_by' => $creator->id]);
    }

    private function createDocument(User $creator, ?Folder $folder, string $title, string $filename, string $contents): Document
    {
        $path = 'test-'.uniqid().'.txt';
        Storage::disk('documents')->put($path, $contents);
        $document = Document::query()->create([
            'folder_id' => $folder?->id,
            'title' => $title,
            'original_filename' => $filename,
            'mime_type' => 'text/plain',
            'size_bytes' => strlen($contents),
            'storage_path' => $path,
            'current_version' => 1,
            'created_by' => $creator->id,
        ]);
        $document->versions()->create([
            'version_number' => 1,
            'original_filename' => $filename,
            'mime_type' => 'text/plain',
            'size_bytes' => strlen($contents),
            'storage_path' => $path,
            'sha256' => hash('sha256', $contents),
            'comment' => 'Carga inicial del archivo',
            'created_by' => $creator->id,
        ]);

        return $document;
    }
}
