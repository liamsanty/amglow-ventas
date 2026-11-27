<?php

namespace App\Http\Controllers;

use App\Http\Requests\EditPasswordRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\MessageBag;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct()
    {
        $this->exigirPermisos('usuario');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $users = User::with('roles')->get();

        return view('user.index', compact('users'));
    }

    public function create(): View
    {
        $roles = Role::orderBy('name')->get();

        return view('user.create', compact('roles'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'estado' => 1,
            ]);

            $user->syncRoles([$request->role]);
        });

        return redirect()->route('users.index')->with('success', 'Usuario registrado');
    }

    public function edit(User $user): View
    {
        $roles = Role::orderBy('name')->get();

        return view('user.edit', compact('user', 'roles'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $esElMismo = $user->id === Auth::id();

        // Nadie se quita a sí mismo el acceso: ni se desactiva ni se cambia de rol
        if ($esElMismo && ((int) $request->estado === 0 || ! $user->hasRole($request->role))) {
            return redirect()->back()->withInput()
                ->with('error', 'No puedes desactivar tu propia cuenta ni cambiar tu propio rol.');
        }

        DB::transaction(function () use ($request, $user) {
            $datos = [
                'name' => $request->name,
                'email' => $request->email,
                'estado' => (int) $request->estado,
            ];

            if ($request->filled('password')) {
                $datos['password'] = Hash::make($request->password);
            }

            $user->update($datos);
            $user->syncRoles([$request->role]);
        });

        return redirect()->route('users.index')->with('success', 'Usuario actualizado');
    }

    /**
     * Desactiva el usuario. No se borra porque sus ventas y compras lo referencian;
     * se puede volver a activar desde "Editar".
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return redirect()->route('users.index')->with('error', 'No puedes desactivar tu propia cuenta.');
        }

        $user->update(['estado' => 0]);

        return redirect()->route('users.index')->with('success', 'Usuario desactivado');
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function editPassword(EditPasswordRequest $request)
    {
        $user = User::where('email', $request->email)->first();

        // Solo se puede cambiar la contraseña de la propia cuenta
        if ($user && $user->id === Auth::id()) {
            return view('auth.edit-password', [
                'email' => $user->email,
                'error' => session('error'),
            ]);
        } else {
            return redirect()->back()
                ->withErrors(['email' => 'Solo puedes cambiar la contraseña de tu propia cuenta.'])
                ->withInput();
        }
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        if ($request->password != $request->confirmPassword || strlen((string) $request->password) < 8) {
            $errors = new MessageBag([
                'message' => ['Las contraseñas no coinciden o tienen menos de 8 caracteres.'],
            ]);

            return view('auth.edit-password', [
                'email' => $user->email,
                'errors' => $errors,
            ]);
        }

        $password = Hash::make($request->password);

        // Se ignora el email del formulario: se actualiza solo el usuario con sesión iniciada
        DB::table('users')
            ->where('id', $user->id)
            ->update(['password' => $password]);

        return redirect()->route('panel')->with('success', 'Contraseña actualizada');
    }
}
