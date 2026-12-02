<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\PracticeAiInsightsService;
use Illuminate\Console\Command;

class GenerateWeeklyAiSummaryCommand extends Command
{
    protected $signature = 'practice:generate-weekly-summary';
    protected $description = 'Generate the weekly Monday morning AI practice status summary for Partners';

    public function handle(PracticeAiInsightsService $ai): int
    {
        $partner = User::whereHas('role', fn ($q) => $q->where('hierarchy_level', Role::LEVEL_PARTNER))->first();
        $report = $ai->generateWeeklySummary($partner);

        $this->info("Generated AI Practice Report #{$report->id}.");

        return self::SUCCESS;
    }
}
