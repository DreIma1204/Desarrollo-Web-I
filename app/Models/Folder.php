<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Folder extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'parent_id',
        'created_by',
        'deleted_by',
        'trash_batch_id',
    ];

    protected $casts = [
        'deleted_by' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function containsDocumentLockedByAnotherUser(User $user): bool
    {
        if ($this->documents()
            ->whereNotNull('locked_by')
            ->where('locked_by', '!=', $user->id)
            ->where('locked_at', '>=', now()->subHours(2))
            ->exists()) {
            return true;
        }

        foreach ($this->children()->get() as $child) {
            if ($child->containsDocumentLockedByAnotherUser($user)) {
                return true;
            }
        }

        return false;
    }
}
