<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('cbt:submit-expired')->everyMinute()->withoutOverlapping();
Schedule::command('cbt:send-reminders')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('cbt:purge-snapshots')->dailyAt('02:30')->withoutOverlapping();
