<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
        $roles = $this->rolesQuePuedeDar();

        return view('user.create', compact('roles'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        if ($request->role === self::ADMINISTRADOR && ! $this->esAdministrador()) {
            return redirect()->back()->withInput()->with('error', 'Solo un Administrador puede dar el rol Administrador.');
        }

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

    public function edit(User $user): View|RedirectResponse
    {
        if ($error = $this->noPuedeTocar($user)) {
            return redirect()->route('users.index')->with('error', $error);
        }

        $roles = $this->rolesQuePuedeDar();

        return view('user.edit', compact('user', 'roles'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        if ($error = $this->noPuedeTocar($user)) {
            return redirect()->route('users.index')->with('error', $error);
        }

        if ($request->role === self::ADMINISTRADOR && ! $this->esAdministrador()) {
            return redirect()->back()->withInput()->with('error', 'Solo un Administrador puede dar el rol Administrador.');
        }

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

        if ($error = $this->noPuedeTocar($user)) {
            return redirect()->route('users.index')->with('error', $error);
        }

        $user->update(['estado' => 0]);

        return redirect()->route('users.index')->with('success', 'Usuario desactivado');
    }

    /**
     * Quien no es Administrador no edita ni desactiva a un Administrador
     * (podría cambiarle la contraseña y entrar con su cuenta).
     */
    private function noPuedeTocar(User $user): ?string
    {
        return $user->hasRole(self::ADMINISTRADOR) && ! $this->esAdministrador()
            ? 'Solo un Administrador puede modificar a otro Administrador.'
            : null;
    }

    /**
     * Roles que aparecen en el formulario: sin Administrador para quien no lo es.
     *
     * @return Collection<int, Role>
     */
    private function rolesQuePuedeDar(): Collection
    {
        return Role::orderBy('name')
            ->when(! $this->esAdministrador(), fn ($q) => $q->where('name', '!=', self::ADMINISTRADOR))
            ->get();
    }

    public function editPassword(): View
    {
        return view('auth.edit-password');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->update(['password' => Hash::make($request->validated('password'))]);

        $request->session()->regenerate();

        return redirect()->route('panel')->with('success', 'Contraseña actualizada');
    }
}
