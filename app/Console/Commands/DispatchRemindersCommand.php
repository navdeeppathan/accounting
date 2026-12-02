<?php

namespace App\Console\Commands;

use App\Services\ReminderEngineService;
use Illuminate\Console\Command;

class DispatchRemindersCommand extends Command
{
    protected $signature = 'reminders:dispatch';
    protected $description = 'Dispatch scheduled client/staff reminders and manager escalations';

    public function handle(ReminderEngineService $engine): int
    {
        $result = $engine->dispatchPendingReminders();
        $this->info("Sent: {$result['sent']}, Escalated: {$result['escalated']}, Stopped: {$result['stopped']}.");

        return self::SUCCESS;
    }
}
