<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EngagementSurveyResponse extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'survey_id',
        'overall_score',
        'answers_json',
        'submitted_at',
    ];

    protected $casts = [
        'overall_score' => 'integer',
        'answers_json' => 'array',
        'submitted_at' => 'datetime',
    ];

    public function survey(): BelongsTo
    {
        return $this->belongsTo(EngagementSurvey::class, 'survey_id');
    }
}
