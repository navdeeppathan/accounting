<?php

namespace App\Console\Commands;

use App\Services\DeadlineGeneratorService;
use Illuminate\Console\Command;

class RefreshDeadlinesCommand extends Command
{
    protected $signature = 'deadlines:refresh-statuses';
    protected $description = 'Recalculate traffic-light statuses (upcoming/due_soon/overdue) for unfiled deadlines';

    public function handle(DeadlineGeneratorService $generator): int
    {
        $count = $generator->refreshStatuses();
        $this->info("Updated {$count} deadline status(es).");

        return self::SUCCESS;
    }
}
