<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('original_filename');
            $table->string('mime_type');
            $table->unsignedBigInteger('size_bytes');
            $table->string('storage_path');
            $table->string('comment', 500)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['document_id', 'version_number']);
        });

        DB::table('documents')
            ->orderBy('id')
            ->chunk(500, function ($documents) {
                $now = now();
                $versions = $documents->map(fn ($document) => [
                    'document_id' => $document->id,
                    'version_number' => 1,
                    'original_filename' => $document->original_filename,
                    'mime_type' => $document->mime_type,
                    'size_bytes' => $document->size_bytes,
                    'storage_path' => $document->storage_path,
                    'comment' => null,
                    'created_by' => $document->created_by,
                    'created_at' => $document->created_at ?? $now,
                    'updated_at' => $document->updated_at ?? $now,
                ])->all();

                if ($versions !== []) {
                    DB::table('document_versions')->insert($versions);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_versions');
    }
};
