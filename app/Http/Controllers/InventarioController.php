<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Services\KardexService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Inventario (punto 14 de la revisión): existencias valorizadas, kardex de cada
 * producto y ajustes manuales de stock.
 */
class InventarioController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:ver-inventario')->only(['index', 'kardex']);
        $this->middleware('permission:ajustar-inventario')->only(['ajuste', 'guardarAjuste']);
    }

    public function index(KardexService $kardex): View
    {
        $productos = Producto::with('marca.caracteristica')->orderBy('nombre')->get();

        $costos = $kardex->costosActuales($productos->pluck('id')->all());
        $productos->each(function (Producto $p) use ($costos) {
            $p->setAttribute('costo', $costos[$p->id] ?? 0);
            $p->setAttribute('valor', $p->stock * ($costos[$p->id] ?? 0));
        });

        $valorTotal = $productos->sum('valor');

        return view('inventario.index', compact('productos', 'valorTotal'));
    }

    public function kardex(Producto $producto): View
    {
        $movimientos = $producto->kardex()->with('user')->orderByDesc('id')->get();

        return view('inventario.kardex', compact('producto', 'movimientos'));
    }

    public function ajuste(Producto $producto): View
    {
        return view('inventario.ajuste', compact('producto'));
    }

    public function guardarAjuste(Request $request, Producto $producto, KardexService $kardex): RedirectResponse
    {
        $datos = $request->validate([
            'sentido' => 'required|in:entrada,salida',
            'cantidad' => 'required|integer|min:1|max:1000000',
            'motivo' => 'required|string|max:150',
        ], [], [
            'sentido' => 'tipo de ajuste',
        ]);

        $kardex->ajustar($producto, $datos['sentido'], (int) $datos['cantidad'], 'Ajuste: '.$datos['motivo']);

        return redirect()->route('inventario.kardex', $producto)->with('success', 'Ajuste registrado');
    }
}
