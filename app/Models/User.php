<?php

namespace App\Models;

use App\Enums\RoleName;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    protected $fillable = [
        'role_id',
        'username',
        'email',
        'password',
        'telpon',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id', 'id_role');
    }

    public function client(): HasOne
    {
        return $this->hasOne(Client::class, 'user_id', 'id_user');
    }

    public function projectsCreated(): HasMany
    {
        return $this->hasMany(Project::class, 'created_by', 'id_user');
    }

    public function isAdmin(): bool
    {
        return $this->role?->role === RoleName::Admin->value;
    }

    public function isClient(): bool
    {
        return $this->role?->role === RoleName::Client->value;
    }
}
