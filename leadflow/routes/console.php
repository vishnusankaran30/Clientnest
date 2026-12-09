<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Runs when "schedule:run" (cron) or "schedule:work" is active. Time is in APP_TIMEZONE.
Schedule::command('follow-ups:send-reminders')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('payments:mark-overdue')->dailyAt('08:05')->withoutOverlapping();
Schedule::command('deals:send-renewal-reminders')->dailyAt('08:10')->withoutOverlapping();
Schedule::command('meetings:send-reminders')->everyMinute()->withoutOverlapping();

// Public demo only: wipe and re-seed once a day (APP_TIMEZONE time).
Schedule::command('demo:reset --force')->dailyAt('03:00')->when(fn () => config('demo.enabled'))->withoutOverlapping();
