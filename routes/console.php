<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('assessment:invoice-schools')->monthlyOn(1, '02:00')->withoutOverlapping();
Schedule::command('assessment:expire-entitlements')->hourly()->withoutOverlapping();
Schedule::command('assessment:send-guardian-progress')->weeklyOn(7, '18:00')->withoutOverlapping();
Schedule::command('assessment:send-expiry-reminders')->dailyAt('08:00')->withoutOverlapping();
