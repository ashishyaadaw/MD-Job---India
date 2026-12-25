<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

Schedule::command('jobs:expire')->hourly()->withoutOverlapping();
Schedule::command('mdjob:prune')->dailyAt('03:15')->withoutOverlapping();
Schedule::command('auth:clear-resets')->daily();
