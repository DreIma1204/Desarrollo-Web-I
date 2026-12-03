<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(static function (): void {
            throw new LogicException('Los registros de auditoría no se pueden modificar.');
        });

        static::deleting(static function (): void {
            throw new LogicException('Los registros de auditoría no se pueden eliminar.');
        });
    }

    protected $fillable = [
        'user_id',
        'action',
        'target_type',
        'target_id',
        'description',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'target_id' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
