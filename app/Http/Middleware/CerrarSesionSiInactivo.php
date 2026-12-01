<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si el administrador desactiva a un usuario que tiene la sesión abierta,
 * lo saca en su siguiente clic.
 */
class CerrarSesionSiInactivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && (int) $user->estado !== 1) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors('Tu usuario está desactivado. Habla con el administrador.');
        }

        return $next($request);
    }
}
