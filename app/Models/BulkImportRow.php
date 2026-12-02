<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BulkImportRow extends Model
{
    protected $fillable = [
        'batch_id',
        'row_number',
        'raw_data',
        'validation_errors',
        'status',
        'created_client_id',
    ];

    protected $casts = [
        'raw_data' => 'array',
        'validation_errors' => 'array',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(BulkImportBatch::class, 'batch_id');
    }

    public function createdClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'created_client_id');
    }
}
