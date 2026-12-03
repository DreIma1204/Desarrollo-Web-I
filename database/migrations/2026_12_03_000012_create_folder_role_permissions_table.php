<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folder_role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('folder_id')->constrained()->cascadeOnDelete();
            $table->string('role');
            $table->string('access_level');
            $table->timestamps();
            $table->unique(['folder_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('folder_role_permissions');
    }
};
