<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('clients:sync-companies-house')->dailyAt('02:00');
        $schedule->command('jobs:generate-recurring')->dailyAt('05:00');
        $schedule->command('deadlines:refresh-statuses')->dailyAt('06:00');
        $schedule->command('reminders:dispatch')->dailyAt('08:30');
        $schedule->command('practice:generate-weekly-summary')->weeklyOn(1, '07:30');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
