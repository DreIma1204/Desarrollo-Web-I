<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    /**
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'role' => UserRole::class,
    ];

    public function isAdministrador(): bool
    {
        return $this->role === UserRole::Administrador;
    }

    public function canManageDocuments(): bool
    {
        return in_array($this->role, [UserRole::Administrador, UserRole::Editor], true);
    }

    public function canReviewDocuments(): bool
    {
        return in_array($this->role, [UserRole::Administrador, UserRole::Revisor], true);
    }

    public function folders(): HasMany
    {
        return $this->hasMany(Folder::class, 'created_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'created_by');
    }

    public function documentVersions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class, 'created_by');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function roleBadgeClasses(): string
    {
        return match ($this->role) {
            UserRole::Administrador => 'bg-slate-800 text-white',
            UserRole::Editor => 'bg-sky-100 text-sky-800',
            UserRole::Revisor => 'bg-amber-100 text-amber-800',
            UserRole::Lector => 'bg-emerald-100 text-emerald-800',
        };
    }
}
