<?php

namespace App\Http\Middleware;

use App\Support\MigracionesAutomaticas;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tras un despliegue, la primera visita aplica las migraciones nuevas
 * (solo con AUTO_MIGRATE=true). Ver App\Support\MigracionesAutomaticas.
 */
class AplicarMigracionesPendientes
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('app.auto_migrate')) {
            app(MigracionesAutomaticas::class)->ejecutarSiHaceFalta();
        }

        return $next($request);
    }
}
