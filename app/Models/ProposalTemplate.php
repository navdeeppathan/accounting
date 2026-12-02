<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProposalTemplate extends Model
{
    protected $fillable = [
        'name',
        'type',
        'client_type_id',
        'body_html',
        'default_services_json',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'default_services_json' => 'array',
        'is_active' => 'boolean',
    ];

    public function clientType(): BelongsTo
    {
        return $this->belongsTo(ClientType::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
