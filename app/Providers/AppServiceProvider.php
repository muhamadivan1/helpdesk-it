<?php

namespace App\Providers;

use App\Support\BusinessHours;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Satu kalender jam kerja untuk seluruh aplikasi (dibaca dari config/helpdesk.php)
        $this->app->singleton(BusinessHours::class, fn () => BusinessHours::fromConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Tangkap N+1 query & atribut yang tidak ada saat development
        Model::shouldBeStrict(! app()->isProduction());
    }
}
