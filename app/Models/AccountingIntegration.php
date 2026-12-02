<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingIntegration extends Model
{
    protected $fillable = [
        'provider',
        'tenant_id',
        'tenant_name',
        'access_token_encrypted',
        'refresh_token_encrypted',
        'token_expires_at',
        'is_connected',
        'last_synced_at',
        'connected_by',
    ];

    protected $casts = [
        'is_connected' => 'boolean',
        'token_expires_at' => 'datetime',
        'last_synced_at' => 'datetime',
    ];

    public function connector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'connected_by');
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(AccountingSyncLog::class, 'integration_id')->latest('created_at');
    }
}
