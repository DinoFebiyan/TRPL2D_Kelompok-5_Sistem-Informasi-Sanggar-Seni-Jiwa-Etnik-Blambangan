<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// penjadwalan setiap minggu sekali
Schedule::command('db:backup')->weeklyOn(0, '02:00');

// BUG-51: jalankan queue worker terpusat lewat scheduler dengan lock
// `withoutOverlapping()` agar cron tiap menit tidak menumpuk proses worker.
Schedule::command('queue:work --stop-when-empty --max-time=55')
    ->everyMinute()
    ->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
