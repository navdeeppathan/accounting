<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowTemplateStep extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'workflow_template_id',
        'step_order',
        'title',
        'description',
        'default_role_id',
        'duration_days',
        'requires_client_upload',
    ];

    protected $casts = [
        'step_order' => 'integer',
        'duration_days' => 'integer',
        'requires_client_upload' => 'boolean',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(WorkflowTemplate::class, 'workflow_template_id');
    }

    public function defaultRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'default_role_id');
    }
}
