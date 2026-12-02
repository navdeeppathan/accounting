<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientType extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'required_fields_schema',
        'default_deadlines',
        'is_active',
    ];

    protected $casts = [
        'required_fields_schema' => 'array',
        'default_deadlines' => 'array',
        'is_active' => 'boolean',
    ];

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }
}
