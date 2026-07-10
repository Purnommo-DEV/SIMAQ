<?php

namespace App\Models;

use App\Enums\UserStatus;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'guard_name',
        'description',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => UserStatus::class,
        ];
    }

    public function legacyUsers(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', UserStatus::Active->value);
    }
}
