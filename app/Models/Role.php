<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const LEVEL_PARTNER = 1;
    public const LEVEL_MANAGER = 2;
    public const LEVEL_ACCOUNTANT = 3;
    public const LEVEL_JUNIOR = 4;
    public const LEVEL_BOOKKEEPER = 5;
    public const LEVEL_CLIENT = 9;

    protected $fillable = [
        'name',
        'slug',
        'hierarchy_level',
        'description',
    ];

    protected $casts = [
        'hierarchy_level' => 'integer',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    /**
     * Lower hierarchy_level means higher authority (1 = Partner).
     */
    public function isAtLeast(int $level): bool
    {
        return $this->hierarchy_level <= $level;
    }
}
