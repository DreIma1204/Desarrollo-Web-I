<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('document_versions')
            ->where('review_status', 'Requiere cambios')
            ->update(['review_status' => 'Denegado']);
    }

    public function down(): void
    {
        DB::table('document_versions')
            ->where('review_status', 'Denegado')
            ->update(['review_status' => 'Requiere cambios']);
    }
};
