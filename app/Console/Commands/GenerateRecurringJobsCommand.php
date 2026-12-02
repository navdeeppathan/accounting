<?php

namespace App\Console\Commands;

use App\Services\WorkflowEngineService;
use Illuminate\Console\Command;

class GenerateRecurringJobsCommand extends Command
{
    protected $signature = 'jobs:generate-recurring';
    protected $description = 'Instantiate recurring monthly/quarterly/yearly workflow jobs and tasks';

    public function handle(WorkflowEngineService $engine): int
    {
        $count = $engine->generateDueRecurringJobs();
        $this->info("Generated {$count} recurring job(s).");

        return self::SUCCESS;
    }
}
