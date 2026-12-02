<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BulkImportBatch extends Model
{
    protected $fillable = [
        'uploaded_by',
        'filename',
        'total_rows',
        'valid_rows',
        'error_rows',
        'status',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(BulkImportRow::class, 'batch_id')->orderBy('row_number');
    }
}
