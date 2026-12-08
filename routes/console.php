<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// All scheduled jobs. Turned off with SCHEDULER_ENABLED=false (e.g. on a dev machine)
// so a local copy never pulls punches, marks absentees or emails employees.
if (config('app.scheduler_enabled')) {
    // Module 3 - reconcile raw biometric/RFID punches into attendance rows every 5 minutes
    Schedule::command('attendance:process-biometric')->everyFiveMinutes();

    // Module 3 - mark employees with no punch and no leave/wfh/od as absent, once a day after shift end
    Schedule::command('attendance:mark-absentees')->dailyAt('23:30');

    // Module 3/14 - email employees who still haven't punched in by mid-morning (India time)
    Schedule::command('attendance:notify-missed-punches')
        ->dailyAt('10:10')
        ->timezone('Asia/Kolkata')
        ->withoutOverlapping();

    /*
     * Module 3 - Attd_Matrix catch-up, run every 2 hours (India time).
     *
     * One command, three steps in order: pull today's punches, rebuild
     * today's attendance from the day so far, then push it back to the vendor.
     * Running through the day keeps capturing punches the vendor adds late.
     *
     * timezone() pins the schedule to Asia/Kolkata regardless of the server clock;
     * withoutOverlapping() stops a slow vendor stacking a second run on the first;
     * the push step no-ops when ATTD_MATRIX_PUSH_ENABLED is false.
     */
    Schedule::command('attendance:sync-matrix --date=today --process --push')
        ->everyTwoHours()
        ->timezone('Asia/Kolkata')
        ->withoutOverlapping();
}
