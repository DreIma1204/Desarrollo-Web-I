<?php

namespace App\Models;

use App\Enums\DocumentReviewStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_id',
        'version_number',
        'original_filename',
        'mime_type',
        'size_bytes',
        'storage_path',
        'sha256',
        'comment',
        'review_status',
        'review_comment',
        'reviewed_by',
        'reviewed_at',
        'created_by',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'size_bytes' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isApproved(): bool
    {
        return $this->review_status === DocumentReviewStatus::Aprobado->value;
    }

    public function readableSize(): string
    {
        $size = (float) $this->size_bytes;
        $units = ['B', 'KB', 'MB', 'GB'];

        foreach ($units as $unit) {
            if ($size < 1024 || $unit === 'GB') {
                return number_format($size, $unit === 'B' ? 0 : 1).' '.$unit;
            }

            $size /= 1024;
        }

        return number_format($size, 1).' GB';
    }
}
