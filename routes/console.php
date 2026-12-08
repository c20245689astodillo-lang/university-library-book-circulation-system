<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| SCHEDULED ARCHIVE CLEANUP
|--------------------------------------------------------------------------
*/

Schedule::command('archives:soft-delete-expired')
    ->dailyAt('00:15')
    ->withoutOverlapping();

/*
|--------------------------------------------------------------------------
| CONSOLE COMMANDS
|--------------------------------------------------------------------------
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
