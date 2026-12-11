<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule; // ⬅️ TAMBAHKAN INI

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// ⬇️ TAMBAHKAN BARIS INI UNTUK AUTO-FILL ALAMAT
Schedule::command('absensi:fill-location-names')->dailyAt('02:00');
