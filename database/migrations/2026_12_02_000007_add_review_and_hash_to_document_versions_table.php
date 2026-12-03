<?php

use App\Enums\DocumentReviewStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_versions', function (Blueprint $table) {
            $table->char('sha256', 64)->nullable()->after('storage_path');
            $table->string('review_status')->default(DocumentReviewStatus::Pendiente->value)->after('comment');
            $table->text('review_comment')->nullable()->after('review_status');
            $table->foreignId('reviewed_by')->nullable()->after('review_comment')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $table->index(['document_id', 'review_status', 'version_number'], 'document_versions_review_lookup');
        });

        DB::table('document_versions')->update([
            'review_status' => DocumentReviewStatus::Revisada->value,
        ]);
    }

    public function down(): void
    {
        Schema::table('document_versions', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
            $table->dropIndex('document_versions_review_lookup');
            $table->dropColumn(['sha256', 'review_status', 'review_comment', 'reviewed_by', 'reviewed_at']);
        });
    }
};
