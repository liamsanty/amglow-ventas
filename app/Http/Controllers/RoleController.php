<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /** El rol que puede todo: no se borra ni se renombra. */
    private const ADMINISTRADOR = 'Administrador';

    public function __construct()
    {
        $this->exigirPermisos('rol');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $roles = Role::withCount(['users', 'permissions'])->get();

        return view('role.index', compact('roles'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $modulos = $this->permisosPorModulo();

        return view('role.create', compact('modulos'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $rol = Role::create(['name' => $request->name]);
            $rol->syncPermissions($this->permisosElegidos($request->permission));
        });

        return redirect()->route('roles.index')->with('success', 'Rol registrado');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Role $role): View
    {
        $modulos = $this->permisosPorModulo();

        return view('role.edit', compact('role', 'modulos'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        if ($role->name === self::ADMINISTRADOR && $request->name !== self::ADMINISTRADOR) {
            return redirect()->back()->withInput()
                ->with('error', 'El rol Administrador no se puede renombrar.');
        }

        DB::transaction(function () use ($request, $role) {
            $role->update(['name' => $request->name]);
            $role->syncPermissions($this->permisosElegidos($request->permission));
        });

        return redirect()->route('roles.index')->with('success', 'Rol actualizado');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Role $role): RedirectResponse
    {
        if ($role->name === self::ADMINISTRADOR) {
            return redirect()->route('roles.index')->with('error', 'El rol Administrador no se puede eliminar.');
        }

        if ($role->users()->exists()) {
            return redirect()->route('roles.index')
                ->with('error', 'No se puede eliminar el rol: tiene usuarios. Cámbiales el rol primero.');
        }

        $role->delete();

        return redirect()->route('roles.index')->with('success', 'Rol eliminado');
    }

    /**
     * Los ids llegan como texto y spatie busca los textos por nombre
     * (por eso antes no guardaba nada): se pasan los modelos.
     *
     * @param  array<int, int|string>  $ids
     * @return Collection<int, Permission>
     */
    private function permisosElegidos(array $ids): Collection
    {
        return Permission::whereIn('id', array_map('intval', $ids))->get();
    }

    /**
     * Permisos agrupados por módulo ("ver-venta" → "venta").
     *
     * @return Collection<array-key, mixed>
     */
    private function permisosPorModulo(): Collection
    {
        return Permission::orderBy('id')->get()
            ->groupBy(fn (Permission $p) => explode('-', $p->name, 2)[1] ?? $p->name)
            ->sortKeys();
    }
}
