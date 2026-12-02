<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ApprovalRequest extends Model
{
    protected $fillable = [
        'action_type',
        'approvable_type',
        'approvable_id',
        'requested_by',
        'required_role_level',
        'reviewed_by',
        'status',
        'request_notes',
        'review_notes',
        'payload',
        'reviewed_at',
    ];

    protected $casts = [
        'required_role_level' => 'integer',
        'payload' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
