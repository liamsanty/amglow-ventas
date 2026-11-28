<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\Movimiento;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Caja (punto 13 de la revisión). Hay una sola caja abierta a la vez para todo
 * el negocio: se abre con un saldo inicial en efectivo, cada venta deja un
 * movimiento con su método de pago, se pueden hacer retiros de efectivo y al
 * cerrar se compara el efectivo contado con el esperado.
 */
class CajaService
{
    public const METODOS = [
        'EFECTIVO' => 'Efectivo',
        'TARJETA' => 'Tarjeta',
        'TRANSFERENCIA' => 'Transferencia',
    ];

    public function abierta(): ?Caja
    {
        return Caja::where('estado', 1)->whereNull('horaFec_cerrado')->latest('id')->first();
    }

    /**
     * @throws ValidationException si no hay caja abierta
     */
    public function abiertaParaVender(): Caja
    {
        $caja = Caja::where('estado', 1)->whereNull('horaFec_cerrado')->latest('id')->lockForUpdate()->first();

        if (! $caja) {
            throw ValidationException::withMessages([
                'caja' => 'No hay caja abierta. Abra la caja antes de registrar ventas.',
            ]);
        }

        return $caja;
    }

    /**
     * @throws ValidationException si ya hay una caja abierta
     */
    public function abrir(float $saldoInicial, int $userId): Caja
    {
        return DB::transaction(function () use ($saldoInicial, $userId) {
            if (Caja::where('estado', 1)->whereNull('horaFec_cerrado')->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['saldo_inicial' => 'Ya hay una caja abierta: ciérrela antes de abrir otra.']);
            }

            return Caja::create([
                'nombre' => 'Caja '.now()->format('d-m-Y H:i'),
                'horaFec_abierto' => now(),
                'saldo_inicial' => round($saldoInicial, 2),
                'estado' => 1,
                'user_id' => $userId,
            ]);
        });
    }

    /**
     * Movimiento de una venta recién registrada (dentro de su transacción).
     */
    public function registrarVenta(Caja $caja, Venta $venta): Movimiento
    {
        return $caja->movimientos()->create([
            'tipo' => 'VENTA',
            'descripcion' => "Venta {$venta->numero_comprobante}",
            'monto' => $venta->total,
            'metodo_pago' => $venta->metodo_pago ?? 'EFECTIVO',
            'venta_id' => $venta->id,
            'user_id' => auth()->id(),
        ]);
    }

    /**
     * Devolución del dinero de una venta anulada (dentro de su transacción).
     *
     * - Si la venta no dejó movimiento en ninguna caja (ventas de antes del módulo
     *   de caja), no se devuelve nada desde la caja: ese dinero nunca entró en ella.
     * - Si sí lo dejó, el dinero sale de la caja abierta; las cajas cerradas no se
     *   tocan, para que su cierre siga cuadrando.
     * - En efectivo, solo si en la caja hay con qué devolverlo.
     *
     * @throws \DomainException si no hay caja abierta o no alcanza el efectivo
     */
    public function registrarAnulacion(Venta $venta): ?Movimiento
    {
        $pasoPorCaja = Movimiento::where('venta_id', $venta->id)->where('tipo', 'VENTA')->exists();
        if (! $pasoPorCaja) {
            return null;
        }

        $caja = Caja::where('estado', 1)->whereNull('horaFec_cerrado')->latest('id')->lockForUpdate()->first();
        if (! $caja) {
            throw new \DomainException('Para anular esta venta hay que abrir la caja: el dinero se devuelve desde la caja abierta.');
        }

        $metodo = $venta->metodo_pago ?? 'EFECTIVO';
        $disponible = $this->resumen($caja)['efectivo_esperado'];
        if ($metodo === 'EFECTIVO' && round((float) $venta->total, 2) > $disponible) {
            throw new \DomainException(
                'En caja hay $'.number_format($disponible, 0, ',', '.').' en efectivo: no alcanza para devolver esta venta ($'
                .number_format((float) $venta->total, 0, ',', '.').').'
            );
        }

        return $caja->movimientos()->create([
            'tipo' => 'ANULACION',
            'descripcion' => "Anulación de la venta {$venta->numero_comprobante}",
            'monto' => $venta->total,
            'metodo_pago' => $venta->metodo_pago ?? 'EFECTIVO',
            'venta_id' => $venta->id,
            'user_id' => auth()->id(),
        ]);
    }

    /**
     * Retiro de efectivo (pago a un proveedor, consignación...).
     *
     * @throws ValidationException si la caja está cerrada o no hay tanto efectivo
     */
    public function retirar(Caja $caja, float $monto, string $descripcion): Movimiento
    {
        return DB::transaction(function () use ($caja, $monto, $descripcion) {
            $caja = Caja::lockForUpdate()->findOrFail($caja->id);
            $this->exigirAbierta($caja);

            $disponible = $this->resumen($caja)['efectivo_esperado'];
            if (round($monto, 2) > $disponible) {
                throw ValidationException::withMessages([
                    'monto' => 'En caja hay $'.number_format($disponible, 0, ',', '.').' en efectivo: no alcanza para ese retiro.',
                ]);
            }

            return $caja->movimientos()->create([
                'tipo' => 'RETIRO',
                'descripcion' => mb_substr($descripcion, 0, 191),
                'monto' => round($monto, 2),
                'metodo_pago' => 'EFECTIVO',
                'user_id' => auth()->id(),
            ]);
        });
    }

    /**
     * Cierra la caja guardando el efectivo esperado y el contado.
     *
     * @throws ValidationException si ya estaba cerrada
     */
    public function cerrar(Caja $caja, float $efectivoContado): Caja
    {
        return DB::transaction(function () use ($caja, $efectivoContado) {
            $caja = Caja::lockForUpdate()->findOrFail($caja->id);
            $this->exigirAbierta($caja);

            $caja->update([
                'horaFec_cerrado' => now(),
                'saldo_esperado' => $this->resumen($caja)['efectivo_esperado'],
                'saldo_final' => round($efectivoContado, 2),
                'estado' => 0,
            ]);

            return $caja;
        });
    }

    /**
     * Totales de la caja.
     *
     * @return array{ventas: array<string, float>, anulaciones: array<string, float>, retiros: float, total_ventas: float, efectivo_esperado: float}
     */
    public function resumen(Caja $caja): array
    {
        $sumas = DB::table('movimientos')
            ->where('caja_id', $caja->id)
            ->selectRaw('tipo, metodo_pago, SUM(monto) as total')
            ->groupBy('tipo', 'metodo_pago')
            ->get();

        $ventas = array_fill_keys(array_keys(self::METODOS), 0.0);
        $anulaciones = $ventas;
        $retiros = 0.0;
        foreach ($sumas as $fila) {
            $total = (float) $fila->total;
            match ($fila->tipo) {
                'VENTA' => $ventas[$fila->metodo_pago] += $total,
                'ANULACION' => $anulaciones[$fila->metodo_pago] += $total,
                'RETIRO' => $retiros += $total,
                default => null,
            };
        }

        $efectivo = (float) $caja->saldo_inicial + $ventas['EFECTIVO'] - $anulaciones['EFECTIVO'] - $retiros;

        return [
            'ventas' => $ventas,
            'anulaciones' => $anulaciones,
            'retiros' => round($retiros, 2),
            'total_ventas' => round(array_sum($ventas) - array_sum($anulaciones), 2),
            'efectivo_esperado' => round($efectivo, 2),
        ];
    }

    private function exigirAbierta(Caja $caja): void
    {
        if ((int) $caja->estado !== 1 || $caja->horaFec_cerrado !== null) {
            throw ValidationException::withMessages(['caja' => 'Esta caja ya está cerrada.']);
        }
    }
}
