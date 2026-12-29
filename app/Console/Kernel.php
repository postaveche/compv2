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
        $schedule->command('hosting:send-payment-reminders --days=30')->dailyAt('09:00');
        $schedule->command('curs:update')->dailyAt('09:30')->withoutOverlapping();
        $schedule->command('sitemap:generate')->dailyAt('03:15')->withoutOverlapping();

        // B2B Accent V2 automation (controlat din /admincp/b2b-v2)
        $schedule->command('b2b:sync-stock')->hourly()->withoutOverlapping();
        $schedule->command('b2b:sync-stock --full')->dailyAt('04:00')->withoutOverlapping();
        $schedule->command('b2b:auto-import')->twiceDaily(5, 14)->withoutOverlapping();

        // Ultra B2B automation (controlat din /admincp/ultra-b2b; limită 100 req/h)
        $schedule->command('ultra:sync-stock')->hourlyAt(20)->withoutOverlapping();
        $schedule->command('ultra:sync-stock --full')->dailyAt('04:30')->withoutOverlapping();
        $schedule->command('ultra:auto-import')->cron('30 5,14 * * *')->withoutOverlapping();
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
