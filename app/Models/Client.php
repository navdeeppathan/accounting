<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'client_type_id',
        'account_manager_id',
        'company_name',
        'trading_name',
        'company_number',
        'company_status',
        'incorporation_date',
        'accounting_ref_date',
        'utr_number',
        'vat_number',
        'vat_scheme',
        'paye_reference',
        'address_line_1',
        'address_line_2',
        'city',
        'postcode',
        'country',
        'email',
        'phone',
        'onboarding_status',
        'companies_house_payload',
        'companies_house_synced_at',
    ];

    protected $casts = [
        'incorporation_date' => 'date',
        'companies_house_payload' => 'array',
        'companies_house_synced_at' => 'datetime',
    ];

    public function clientType(): BelongsTo
    {
        return $this->belongsTo(ClientType::class);
    }

    public function accountManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_manager_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(ClientContact::class)->orderByDesc('is_primary')->orderBy('name');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ClientNote::class)->orderByDesc('is_pinned')->latest();
    }

    public function companiesHouseAlerts(): HasMany
    {
        return $this->hasMany(CompaniesHouseAlert::class)->latest('detected_at');
    }

    public function documentFolders(): HasMany
    {
        return $this->hasMany(DocumentFolder::class)->orderBy('name');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class)->latest();
    }

    public function amlChecks(): HasMany
    {
        return $this->hasMany(AmlCheck::class)->latest();
    }

    public function latestAmlCheck(): HasOne
    {
        return $this->hasOne(AmlCheck::class)->latestOfMany();
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('due_date');
    }

    public function practiceJobs(): HasMany
    {
        return $this->hasMany(PracticeJob::class)->orderBy('due_date');
    }

    public function deadlines(): HasMany
    {
        return $this->hasMany(Deadline::class)->orderBy('due_date');
    }

    public function portalMessages(): HasMany
    {
        return $this->hasMany(PortalMessage::class)->orderBy('created_at');
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class)->latest();
    }

    public function signatureRequests(): HasMany
    {
        return $this->hasMany(SignatureRequest::class)->latest();
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class)->latest('work_date');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('issue_date');
    }

    public function rateOverrides(): HasMany
    {
        return $this->hasMany(ClientRateOverride::class);
    }

    public function provisionDefaultFolders(): void
    {
        $defaults = ['Accounts', 'Tax Returns', 'AML & ID', 'Engagement Letters', 'Receipts & Bank Statements'];

        foreach ($defaults as $folderName) {
            $this->documentFolders()->firstOrCreate(
                ['name' => $folderName],
                ['is_system' => true]
            );
        }
    }

    public function provisionOnboardingTasks(?int $creatorId = null): void
    {
        $checklist = [
            ['title' => 'Send engagement letter & fee proposal', 'days' => 2],
            ['title' => 'Collect AML/KYC ID & proof of address', 'days' => 5],
            ['title' => 'Set up HMRC agent authorisation & accounting software access', 'days' => 7],
        ];

        foreach ($checklist as $item) {
            $this->tasks()->create([
                'assignee_id' => $this->account_manager_id,
                'created_by' => $creatorId,
                'title' => $item['title'],
                'status' => 'to_do',
                'priority' => 'normal',
                'due_date' => now()->addDays($item['days'])->toDateString(),
            ]);
        }
    }
}
