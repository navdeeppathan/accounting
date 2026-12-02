<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EngagementSurvey extends Model
{
    protected $fillable = [
        'title',
        'questions_json',
        'period_month',
        'status',
        'created_by',
        'closes_at',
    ];

    protected $casts = [
        'questions_json' => 'array',
        'closes_at' => 'date',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(EngagementSurveyResponse::class, 'survey_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(EngagementSurveyParticipant::class, 'survey_id');
    }

    public function hasParticipated(int $userId): bool
    {
        return $this->participants()->where('user_id', $userId)->exists();
    }
}
