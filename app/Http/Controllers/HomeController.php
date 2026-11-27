<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Venta;
use App\Services\CajaService;
use App\Services\VentaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Panel principal: accesos a los módulos e indicadores del día (punto 30).
 * Cada indicador se calcula solo si el rol tiene el permiso del módulo.
 */
class HomeController extends Controller
{
    /** Con este stock o menos un producto activo sale como "por agotarse". */
    public const STOCK_BAJO = 5;

    public function index(Request $request, VentaService $ventas, CajaService $cajas): View
    {
        $user = $request->user();
        $indicadores = [];

        if ($user->can('ver-venta')) {
            $activas = Venta::where('estado', 1);

            $indicadores['ventasHoy'] = (clone $activas)->whereDate('fecha_hora', today())
                ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(total), 0) as monto')->first();
            $indicadores['ventasMes'] = (clone $activas)
                ->whereBetween('fecha_hora', [now()->startOfMonth(), now()->endOfMonth()])
                ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(total), 0) as monto')->first();
            $indicadores['masVendidos'] = $ventas
                ->resumenPorProducto(now()->startOfMonth()->toDateString(), null)
                ->take(5);
            $indicadores['ultimasVentas'] = (clone $activas)->with(['cliente.persona', 'user'])
                ->latest('fecha_hora')->take(5)->get();
        }

        if ($user->can('ver-caja')) {
            $caja = $cajas->abierta();
            $indicadores['caja'] = $caja;
            $indicadores['efectivoEnCaja'] = $caja ? $cajas->resumen($caja)['efectivo_esperado'] : null;
        }

        if ($user->can('ver-producto')) {
            $indicadores['stockBajo'] = Producto::where('estado', 1)
                ->where('stock', '<=', self::STOCK_BAJO)
                ->orderBy('stock')->orderBy('nombre')
                ->get(['id', 'codigo', 'nombre', 'stock']);
        }

        return view('panel.index', $indicadores + ['stockBajoLimite' => self::STOCK_BAJO]);
    }
}
