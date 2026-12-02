<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiPracticeReport extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'generated_for_user_id',
        'report_type',
        'prompt_question',
        'summary_markdown',
        'metrics_snapshot',
        'created_at',
    ];

    protected $casts = [
        'metrics_snapshot' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_for_user_id');
    }
}
