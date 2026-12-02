<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmlAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'aml_check_id',
        'actor_id',
        'event',
        'notes',
        'snapshot',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'created_at' => 'datetime',
    ];

    public function amlCheck(): BelongsTo
    {
        return $this->belongsTo(AmlCheck::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
