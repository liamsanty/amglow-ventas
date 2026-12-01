<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Punto 40: el módulo Presentaciones ya no existe, pero sus permisos seguían
 * saliendo en Crear/Editar rol. Se borran (spatie los quita también de los
 * roles y usuarios que los tengan).
 */
return new class extends Migration
{
    private const PERMISOS = [
        'ver-presentacione', 'crear-presentacione', 'editar-presentacione', 'eliminar-presentacione',
    ];

    public function up(): void
    {
        Permission::whereIn('name', self::PERMISOS)->get()->each->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        foreach (self::PERMISOS as $nombre) {
            Permission::findOrCreate($nombre, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
