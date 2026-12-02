<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deadline extends Model
{
    protected $fillable = [
        'client_id',
        'practice_job_id',
        'deadline_type',
        'period_end_date',
        'due_date',
        'status',
        'filing_reference',
        'filed_by',
        'filed_at',
    ];

    protected $casts = [
        'period_end_date' => 'date',
        'due_date' => 'date',
        'filed_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function practiceJob(): BelongsTo
    {
        return $this->belongsTo(PracticeJob::class);
    }

    public function filer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'filed_by');
    }

    public function computeTrafficStatus(): string
    {
        if ($this->status === 'filed' || $this->filed_at !== null) {
            return 'filed';
        }

        if ($this->due_date->isPast() && !$this->due_date->isToday()) {
            return 'overdue';
        }

        if ($this->due_date->lte(now()->addDays(14))) {
            return 'due_soon';
        }

        return 'upcoming';
    }
}
