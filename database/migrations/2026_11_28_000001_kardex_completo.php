<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Punto 13 y 14 de la revisión: el kardex registra cada movimiento de stock.
 * - Nuevos tipos de movimiento (venta, anulaciones) y usuario que lo hizo.
 * - Costo con más cifras (como los montos de ventas).
 * - Saldo inicial (APERTURA) de cada producto con el stock que tiene hoy.
 * - Permisos del módulo Inventario; el Administrador los recibe.
 */
return new class extends Migration
{
    private const PERMISOS = ['ver-inventario', 'ajustar-inventario'];

    public function up(): void
    {
        DB::statement("ALTER TABLE kardex MODIFY tipo_transacion ENUM('APERTURA','COMPRA','VENTA','ANULACION_VENTA','ANULACION_COMPRA','AJUSTE') NOT NULL");

        Schema::table('kardex', function (Blueprint $table) {
            $table->decimal('costo_unitario', 12, 2)->change();
        });

        // Se puede volver a correr si algo falló a la mitad (en MySQL cada ALTER queda hecho)
        if (! Schema::hasColumn('kardex', 'user_id')) {
            Schema::table('kardex', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('costo_unitario')->constrained('users')->nullOnDelete();
            });
        }

        $this->registrarSaldosIniciales();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (self::PERMISOS as $nombre) {
            Permission::findOrCreate($nombre, 'web');
        }
        Role::findOrCreate('Administrador', 'web')->givePermissionTo(self::PERMISOS);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', self::PERMISOS)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::table('kardex')->whereNotIn('tipo_transacion', ['COMPRA', 'AJUSTE', 'APERTURA'])->delete();

        Schema::table('kardex', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->decimal('costo_unitario', 8, 2)->change();
        });

        DB::statement("ALTER TABLE kardex MODIFY tipo_transacion ENUM('COMPRA','AJUSTE','APERTURA') NOT NULL");
    }

    /**
     * Un movimiento de apertura por producto que todavía no tiene kardex,
     * con su stock actual y el costo de su compra más reciente (no anulada).
     */
    private function registrarSaldosIniciales(): void
    {
        $ultimas = DB::table('compra_producto')
            ->join('compras', 'compras.id', '=', 'compra_producto.compra_id')
            ->where('compras.estado', 1)
            ->selectRaw('MAX(compra_producto.id)')
            ->groupBy('compra_producto.producto_id');
        $costos = DB::table('compra_producto')->whereIn('id', $ultimas)->pluck('precio_compra', 'producto_id');

        $ahora = now();
        DB::table('productos')
            ->whereNotIn('id', DB::table('kardex')->select('producto_id'))
            ->orderBy('id')
            ->get(['id', 'stock'])
            ->each(function ($producto) use ($costos, $ahora) {
                DB::table('kardex')->insert([
                    'producto_id' => $producto->id,
                    'tipo_transacion' => 'APERTURA',
                    'descripcion_transaccion' => 'Saldo inicial al activar el kardex',
                    'entrada' => (int) $producto->stock,
                    'salida' => null,
                    'saldo' => (int) $producto->stock,
                    'costo_unitario' => (float) ($costos[$producto->id] ?? 0),
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            });
    }
};
