<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('repes:mark-overdue-activities')->hourly();
Schedule::command('repes:notify-deadlines')->dailyAt('07:00');

Schedule::command('repes:remind-actions')->dailyAt('07:30');
Schedule::command('repes:backup')->dailyAt('02:00');
