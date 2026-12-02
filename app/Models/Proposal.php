<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Proposal extends Model
{
    protected $fillable = [
        'client_id',
        'template_id',
        'created_by',
        'reference_no',
        'title',
        'services_json',
        'billing_frequency',
        'total_fee',
        'rendered_html',
        'status',
        'sent_at',
        'accepted_at',
    ];

    protected $casts = [
        'services_json' => 'array',
        'total_fee' => 'decimal:2',
        'sent_at' => 'datetime',
        'accepted_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ProposalTemplate::class, 'template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function signatureRequest(): HasOne
    {
        return $this->hasOne(SignatureRequest::class)->latestOfMany();
    }
}
