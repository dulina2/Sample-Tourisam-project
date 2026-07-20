<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Auto-cancel expired bookings every 5 minutes
        $schedule->command('bookings:auto-cancel-expired')->everyFiveMinutes();

        // Generate recommendations daily at 2 AM
        $schedule->command('recommendations:generate')
            ->dailyAt('02:00')
            ->withoutOverlapping()
            ->runInBackground();

        // Clean up expired recommendations daily at 3 AM
        $schedule->command('recommendations:cleanup')
            ->dailyAt('03:00')
            ->withoutOverlapping();

        // Update user preferences weekly on Sundays at 1 AM
        $schedule->command('recommendations:update-preferences')
            ->weekly()
            ->sundays()
            ->at('01:00')
            ->withoutOverlapping();

        // Calculate package similarities weekly on Sundays at 4 AM
        $schedule->command('recommendations:calculate-similarities')
            ->weekly()
            ->sundays()
            ->at('04:00')
            ->withoutOverlapping();

        // Send weekly recommendation digests on Mondays at 9 AM
        $schedule->command('recommendations:send-digests --type=weekly --limit=5')
            ->weekly()
            ->mondays()
            ->at('09:00')
            ->withoutOverlapping()
            ->runInBackground();

        // Generate daily analytics at 1 AM
        $schedule->command('analytics:generate-daily')
            ->dailyAt('01:00')
            ->withoutOverlapping();

        // Sync analytics from Python engine daily at 1:30 AM
        $schedule->command('analytics:sync-from-engine')
            ->dailyAt('01:30')
            ->withoutOverlapping()
            ->runInBackground();

        // Retrain analytics models weekly on Sundays at 2 AM
        $schedule->command('analytics:retrain-models')
            ->weekly()
            ->sundays()
            ->at('02:00')
            ->withoutOverlapping()
            ->runInBackground();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
