<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule daily attendance processing (runs every day at 1:00 AM)
Schedule::command('attendance:process-daily')
    ->dailyAt('01:00')
    ->timezone('Asia/Baghdad')
    ->withoutOverlapping();

// Schedule monthly report generation (runs on the 1st of each month at 2:00 AM)
Schedule::command('attendance:generate-monthly-report')
    ->monthlyOn(1, '02:00')
    ->timezone('Asia/Baghdad')
    ->withoutOverlapping();
