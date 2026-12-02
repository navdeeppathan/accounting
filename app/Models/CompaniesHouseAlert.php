<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompaniesHouseAlert extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'client_id',
        'change_type',
        'old_value',
        'new_value',
        'is_acknowledged',
        'acknowledged_by',
        'acknowledged_at',
        'detected_at',
    ];

    protected $casts = [
        'is_acknowledged' => 'boolean',
        'acknowledged_at' => 'datetime',
        'detected_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }
}
