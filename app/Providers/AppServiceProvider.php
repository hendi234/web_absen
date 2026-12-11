<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

// Import Model
use App\Models\AbsenMasuk;
use App\Models\AbsenKeluar;

// Import Observer
use App\Observers\AbsenMasukObserver;
use App\Observers\AbsenKeluarObserver;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Daftarkan Observer yang baru kita pisah
        AbsenMasuk::observe(AbsenMasukObserver::class);
        AbsenKeluar::observe(AbsenKeluarObserver::class);
    }
}
