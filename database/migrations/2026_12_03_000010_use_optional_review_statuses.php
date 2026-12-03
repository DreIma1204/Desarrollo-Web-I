<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('document_versions')
            ->where('review_status', 'Aprobado')
            ->update(['review_status' => 'Revisada']);

        DB::table('document_versions')
            ->whereIn('review_status', ['Denegado', 'Requiere cambios'])
            ->update(['review_status' => 'Con observaciones']);
    }

    public function down(): void
    {
        DB::table('document_versions')
            ->where('review_status', 'Revisada')
            ->update(['review_status' => 'Aprobado']);

        DB::table('document_versions')
            ->where('review_status', 'Con observaciones')
            ->update(['review_status' => 'Denegado']);
    }
};
