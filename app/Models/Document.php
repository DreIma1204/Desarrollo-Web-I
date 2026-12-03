<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'folder_id',
        'title',
        'original_filename',
        'mime_type',
        'size_bytes',
        'storage_path',
        'current_version',
        'created_by',
        'locked_by',
        'locked_at',
        'deleted_by',
        'trash_batch_id',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'current_version' => 'integer',
        'locked_by' => 'integer',
        'locked_at' => 'datetime',
        'deleted_by' => 'integer',
    ];

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class);
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(DocumentComment::class);
    }

    public function isLockedByAnotherUser(User $user): bool
    {
        return $this->hasActiveLock() && (int) $this->locked_by !== (int) $user->id;
    }

    public function hasActiveLock(): bool
    {
        return $this->locked_by !== null
            && $this->locked_at !== null
            && $this->locked_at->gte(now()->subHours(2));
    }

    public function isLockExpired(): bool
    {
        return $this->locked_by !== null && ! $this->hasActiveLock();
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
