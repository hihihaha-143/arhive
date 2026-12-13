<?php

use Illuminate\Support\Facades\Schedule;


use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Ежедневный пересчёт сроков хранения (H2).
Schedule::command('cases:recalc-retention')->dailyAt('02:00')->withoutOverlapping();

// Ежедневный бэкап БД на локальный и сетевой диск + ротация (A6, A7).
Schedule::command('backup:run --only-db')->dailyAt('02:30')->withoutOverlapping();
Schedule::command('backup:clean')->dailyAt('03:00')->withoutOverlapping();
