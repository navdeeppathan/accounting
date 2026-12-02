<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeEntry extends Model
{
    protected $fillable = [
        'user_id',
        'client_id',
        'practice_job_id',
        'task_id',
        'invoice_id',
        'work_date',
        'started_at',
        'ended_at',
        'duration_minutes',
        'hourly_rate',
        'is_billable',
        'description',
    ];

    protected $casts = [
        'work_date' => 'date',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'duration_minutes' => 'integer',
        'hourly_rate' => 'decimal:2',
        'is_billable' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function practiceJob(): BelongsTo
    {
        return $this->belongsTo(PracticeJob::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function billableAmount(): float
    {
        return round(($this->duration_minutes / 60) * (float) $this->hourly_rate, 2);
    }
}
