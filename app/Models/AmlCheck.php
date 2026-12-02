<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AmlCheck extends Model
{
    protected $fillable = [
        'client_id',
        'subject_name',
        'id_document_id',
        'poa_document_id',
        'verification_status',
        'risk_level',
        'questionnaire_answers',
        'verification_provider',
        'external_reference',
        'verified_by',
        'verified_at',
        'next_review_at',
    ];

    protected $casts = [
        'questionnaire_answers' => 'array',
        'verified_at' => 'datetime',
        'next_review_at' => 'date',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function idDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'id_document_id');
    }

    public function poaDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'poa_document_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AmlAuditLog::class)->latest('created_at');
    }

    public function recordAudit(string $event, ?string $notes = null, ?int $actorId = null): AmlAuditLog
    {
        return $this->auditLogs()->create([
            'actor_id' => $actorId ?? auth()->id(),
            'event' => $event,
            'notes' => $notes,
            'snapshot' => [
                'verification_status' => $this->verification_status,
                'risk_level' => $this->risk_level,
                'next_review_at' => $this->next_review_at?->toDateString(),
            ],
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
