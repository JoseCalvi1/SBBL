<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('game:resolve')->weeklyOn(0, '23:59');

        // Community Race (enero a mayo): oleada diaria de drafting a las 03:00 y cierre mensual el día 1 a las 00:10
        $schedule->command('community-race:draft')->dailyAt('03:00');
        $schedule->command('community-race:close-month')->monthlyOn(1, '00:10');

        // Recordatorios Web Push (~1h antes del torneo) a inscritos sin deck
        $schedule->command('events:deck-reminders')->everyTenMinutes();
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
