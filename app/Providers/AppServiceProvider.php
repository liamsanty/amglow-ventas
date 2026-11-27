<?php

namespace App\Providers;

use App\Support\MigracionesAutomaticas;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(MigracionesAutomaticas::class, fn () => MigracionesAutomaticas::desdeConfig());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // En el hosting el SSL lo maneja el proxy: se fuerza https en los enlaces generados
        if (env('FORCE_HTTPS', false)) {
            URL::forceScheme('https');
        }
    }
}
