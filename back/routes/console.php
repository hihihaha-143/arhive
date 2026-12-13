<?php

use Illuminate\Support\Facades\Schedule;


use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Ежедневный пересчёт сроков хранения (H2).
Schedule::command('cases:recalc-retention')->dailyAt('02:00')->withoutOverlapping();
