<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Shared hosting: add one cron entry `* * * * * php artisan schedule:run`.
Schedule::command('media:maintain')->dailyAt('03:00')->withoutOverlapping();
