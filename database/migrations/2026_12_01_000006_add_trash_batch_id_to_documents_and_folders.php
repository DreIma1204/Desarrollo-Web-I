<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->uuid('trash_batch_id')->nullable()->after('deleted_by');
        });

        Schema::table('folders', function (Blueprint $table) {
            $table->uuid('trash_batch_id')->nullable()->after('deleted_by');
        });
    }

    public function down(): void
    {
        Schema::table('folders', function (Blueprint $table) {
            $table->dropColumn('trash_batch_id');
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('trash_batch_id');
        });
    }
};
