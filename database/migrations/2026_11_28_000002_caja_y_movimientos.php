<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Punto 13 de la revisión (caja): se abre y se cierra caja, cada venta deja su
 * movimiento con el método de pago y se pueden registrar retiros de efectivo.
 */
return new class extends Migration
{
    private const PERMISOS = ['ver-caja', 'abrir-caja', 'cerrar-caja'];

    public function up(): void
    {
        // Se puede volver a correr si algo falló a la mitad (en MySQL cada ALTER queda
        // hecho): las columnas nuevas solo se agregan si todavía no existen.
        Schema::table('cajas', function (Blueprint $table) {
            $table->decimal('saldo_inicial', 12, 2)->change();
            $table->decimal('saldo_final', 12, 2)->nullable()->change();
        });
        if (! Schema::hasColumn('cajas', 'saldo_esperado')) {
            Schema::table('cajas', fn (Blueprint $t) => $t->decimal('saldo_esperado', 12, 2)->nullable()->after('saldo_final'));
        }

        DB::statement("ALTER TABLE movimientos MODIFY tipo ENUM('VENTA','RETIRO','ANULACION') NOT NULL");
        DB::statement("ALTER TABLE movimientos MODIFY metodo_pago ENUM('EFECTIVO','TARJETA','TRANSFERENCIA') NOT NULL");
        Schema::table('movimientos', fn (Blueprint $t) => $t->decimal('monto', 12, 2)->change());
        if (! Schema::hasColumn('movimientos', 'venta_id')) {
            Schema::table('movimientos', fn (Blueprint $t) => $t->foreignId('venta_id')->nullable()->after('caja_id')->constrained('ventas')->nullOnDelete());
        }
        if (! Schema::hasColumn('movimientos', 'user_id')) {
            Schema::table('movimientos', fn (Blueprint $t) => $t->foreignId('user_id')->nullable()->after('venta_id')->constrained('users')->nullOnDelete());
        }

        if (! Schema::hasColumn('ventas', 'metodo_pago')) {
            Schema::table('ventas', fn (Blueprint $t) => $t->enum('metodo_pago', ['EFECTIVO', 'TARJETA', 'TRANSFERENCIA'])->default('EFECTIVO')->after('total'));
        }

        // Abierta = estado 1 y sin fecha de cierre. Las que ya tienen fecha de cierre quedan cerradas.
        DB::table('cajas')->whereNotNull('horaFec_cerrado')->update(['estado' => 0]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (self::PERMISOS as $nombre) {
            Permission::findOrCreate($nombre, 'web');
        }
        Role::findOrCreate('Administrador', 'web')->givePermissionTo(self::PERMISOS);

        // Quien vende necesita abrir y cerrar su caja
        $vendedor = Role::where('name', 'Vendedor')->where('guard_name', 'web')->first();
        if ($vendedor && $vendedor->hasPermissionTo('crear-venta')) {
            $vendedor->givePermissionTo(self::PERMISOS);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', self::PERMISOS)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Schema::table('ventas', function (Blueprint $table) {
            $table->dropColumn('metodo_pago');
        });

        DB::table('movimientos')->where('tipo', 'ANULACION')->delete();
        DB::table('movimientos')->where('metodo_pago', 'TRANSFERENCIA')->delete();
        Schema::table('movimientos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('venta_id');
            $table->decimal('monto', 8, 2)->change();
        });
        DB::statement("ALTER TABLE movimientos MODIFY metodo_pago ENUM('EFECTIVO','TARJETA') NOT NULL");
        DB::statement("ALTER TABLE movimientos MODIFY tipo ENUM('VENTA','RETIRO') NOT NULL");

        Schema::table('cajas', function (Blueprint $table) {
            $table->dropColumn('saldo_esperado');
            $table->decimal('saldo_inicial', 8, 2)->change();
            $table->decimal('saldo_final', 8, 2)->nullable()->change();
        });
    }
};
