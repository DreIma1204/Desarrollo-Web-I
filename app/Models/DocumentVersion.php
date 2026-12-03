<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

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
        'content_text',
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

    protected static function booted(): void
    {
        static::updating(function (self $version) {
            $allowedFields = [
                'review_status',
                'review_comment',
                'reviewed_by',
                'reviewed_at',
                'updated_at',
            ];
            $changedFields = array_diff(array_keys($version->getDirty()), $allowedFields);

            if ($changedFields !== []) {
                throw new LogicException('Los metadatos de una versión histórica son inmutables.');
            }
        });
    }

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

    public function comments(): HasMany
    {
        return $this->hasMany(DocumentComment::class);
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
