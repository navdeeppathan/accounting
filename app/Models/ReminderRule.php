<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReminderRule extends Model
{
    protected $fillable = [
        'name',
        'trigger_type',
        'recipient_type',
        'days_before_json',
        'escalate_to_manager_after_days',
        'channel',
        'message_template',
        'is_active',
    ];

    protected $casts = [
        'days_before_json' => 'array',
        'escalate_to_manager_after_days' => 'integer',
        'is_active' => 'boolean',
    ];

    public function logs(): HasMany
    {
        return $this->hasMany(ReminderLog::class)->latest();
    }
}
