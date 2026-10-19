<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled Background Tasks SIKP
|--------------------------------------------------------------------------
| Menjadwalkan pemindaian jatuh tempo harian dan pencadangan sistem
| otomatis menggunakan database queue PostgreSQL.
*/

// Pemindaian otomatis jatuh tempo H-90 s/d H-1 setiap hari pukul 07:00 WIB
Schedule::command('sikp:scan-reminders')
    ->dailyAt('07:00')
    ->name('scan-promotion-reminders')
    ->withoutOverlapping();

// Pencadangan basis data dan berkas lampiran setiap hari pukul 01:00 WIB
Schedule::command('sikp:backup')
    ->dailyAt('01:00')
    ->name('system-automated-backup')
    ->withoutOverlapping();
