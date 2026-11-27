<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Punto 19: los permisos pasan a controlar el acceso.
 * - Agrega los permisos de Usuarios y Roles (antes no existían).
 * - Administrador queda con todos.
 * - Vendedor, si no tiene ningún permiso, recibe los de vender; el
 *   administrador los puede cambiar después en la pantalla de Roles.
 */
return new class extends Migration
{
    private const NUEVOS = [
        'ver-usuario', 'crear-usuario', 'editar-usuario', 'eliminar-usuario',
        'ver-rol', 'crear-rol', 'editar-rol', 'eliminar-rol',
    ];

    private const MODULOS = [
        'categoria' => ['ver', 'crear', 'editar', 'eliminar'],
        'cliente' => ['ver', 'crear', 'editar', 'eliminar'],
        'compra' => ['ver', 'crear', 'mostrar', 'eliminar'],
        'marca' => ['ver', 'crear', 'editar', 'eliminar'],
        'presentacione' => ['ver', 'crear', 'editar', 'eliminar'],
        'producto' => ['ver', 'crear', 'editar', 'eliminar'],
        'proveedore' => ['ver', 'crear', 'editar', 'eliminar'],
        'venta' => ['ver', 'crear', 'mostrar', 'eliminar'],
    ];

    private const VENDEDOR = [
        'ver-venta', 'crear-venta', 'mostrar-venta',
        'ver-cliente', 'crear-cliente', 'editar-cliente',
        'ver-producto',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Los 32 de siempre (por si la base es nueva) y los nuevos
        $nombres = self::NUEVOS;
        foreach (self::MODULOS as $modulo => $acciones) {
            foreach ($acciones as $accion) {
                $nombres[] = "{$accion}-{$modulo}";
            }
        }
        foreach ($nombres as $nombre) {
            Permission::findOrCreate($nombre, 'web');
        }

        Role::findOrCreate('Administrador', 'web')->syncPermissions(Permission::all());

        $vendedor = Role::findOrCreate('Vendedor', 'web');
        if ($vendedor->permissions()->count() === 0) {
            $vendedor->syncPermissions(self::VENDEDOR);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', self::NUEVOS)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
