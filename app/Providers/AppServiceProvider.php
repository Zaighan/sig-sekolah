<?php

namespace App\Providers;

use App\Models\ProfilSekolah;
use App\Models\Sekolah;
use App\Observers\AktivitasObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Sekolah::observe(AktivitasObserver::class);
        ProfilSekolah::observe(AktivitasObserver::class);
    }
}