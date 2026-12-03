<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->index(['deleted_at', 'title'], 'documents_active_title_idx');
            $table->index(['deleted_at', 'original_filename'], 'documents_active_filename_idx');
            $table->index(['folder_id', 'deleted_at'], 'documents_folder_active_idx');
        });

        Schema::table('folders', function (Blueprint $table) {
            $table->index(['deleted_at', 'name'], 'folders_active_name_idx');
            $table->index(['parent_id', 'deleted_at'], 'folders_parent_active_idx');
        });
    }

    public function down(): void
    {
        Schema::table('folders', function (Blueprint $table) {
            $table->dropIndex('folders_active_name_idx');
            $table->dropIndex('folders_parent_active_idx');
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex('documents_active_title_idx');
            $table->dropIndex('documents_active_filename_idx');
            $table->dropIndex('documents_folder_active_idx');
        });
    }
};
