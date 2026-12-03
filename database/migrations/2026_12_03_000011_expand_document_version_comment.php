<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE document_versions MODIFY comment VARCHAR(500) NULL');
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE document_versions ALTER COLUMN comment TYPE VARCHAR(500)');
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if (! in_array($driver, ['mysql', 'pgsql'], true)) {
            return;
        }

        if (DB::table('document_versions')->whereRaw('length(comment) > 255')->exists()) {
            throw new \RuntimeException('No se puede reducir el comentario: existen valores de más de 255 caracteres.');
        }

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE document_versions MODIFY comment VARCHAR(255) NULL');
        } else {
            DB::statement('ALTER TABLE document_versions ALTER COLUMN comment TYPE VARCHAR(255)');
        }
    }
};
