<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PracticeJob extends Model
{
    use SoftDeletes;

    protected $table = 'practice_jobs';

    protected $fillable = [
        'client_id',
        'workflow_template_id',
        'owner_id',
        'title',
        'period_label',
        'scheduled_start_date',
        'due_date',
        'recurrence',
        'next_recurrence_date',
        'status',
    ];

    protected $casts = [
        'scheduled_start_date' => 'date',
        'due_date' => 'date',
        'next_recurrence_date' => 'date',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function workflowTemplate(): BelongsTo
    {
        return $this->belongsTo(WorkflowTemplate::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'practice_job_id')->orderBy('due_date');
    }
}
