<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('panel');
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {

        // Validaciones credenciales

        if (! Auth::validate($request->only('email', 'password'))) {
            return redirect()->to('login')->withErrors('El usuario o la contraseña no son correctos. Inténtalo de nuevo.');

        }

        /** @var User $user */
        $user = Auth::getProvider()->retrieveByCredentials($request->only('email', 'password'));

        // Un usuario desactivado no puede entrar
        if ((int) $user->estado !== 1) {
            return redirect()->to('login')->withErrors('Tu usuario está desactivado. Habla con el administrador.');
        }

        // "Recordarme": deja una cookie para no pedir la clave durante 30 días
        Auth::login($user, $request->boolean('remember'));
        // Sesión nueva tras entrar (evita la fijación de sesión)
        $request->session()->regenerate();

        return redirect()->route('panel')->with('login', 'Bienvenido '.$user->name);
    }
}
