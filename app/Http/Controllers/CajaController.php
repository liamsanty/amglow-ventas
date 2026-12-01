<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use App\Services\CajaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Caja (punto 13 de la revisión): abrir, ver movimientos, retirar efectivo y cerrar.
 */
class CajaController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:ver-caja')->only(['index', 'show']);
        $this->middleware('permission:abrir-caja')->only(['create', 'store', 'retirar']);
        $this->middleware('permission:cerrar-caja')->only('cerrar');
    }

    public function index(CajaService $cajas): View
    {
        $lista = Caja::with('user')->orderByDesc('id')->get();
        $abierta = $cajas->abierta();

        return view('caja.index', ['cajas' => $lista, 'abierta' => $abierta]);
    }

    public function create(CajaService $cajas): View|RedirectResponse
    {
        if ($abierta = $cajas->abierta()) {
            return redirect()->route('cajas.show', $abierta)->with('error', 'Ya hay una caja abierta.');
        }

        return view('caja.create');
    }

    public function store(Request $request, CajaService $cajas): RedirectResponse
    {
        $datos = $request->validate([
            'saldo_inicial' => 'required|numeric|min:0|max:9999999999',
        ]);

        $caja = $cajas->abrir((float) $datos['saldo_inicial'], (int) $request->user()->id);

        return redirect()->route('cajas.show', $caja)->with('success', 'Caja abierta');
    }

    public function show(Caja $caja, CajaService $cajas): View
    {
        $movimientos = $caja->movimientos()->with('user')->orderByDesc('id')->get();
        $resumen = $cajas->resumen($caja);
        $metodos = CajaService::METODOS;

        return view('caja.show', compact('caja', 'movimientos', 'resumen', 'metodos'));
    }

    public function retirar(Request $request, Caja $caja, CajaService $cajas): RedirectResponse
    {
        $datos = $request->validate([
            'monto' => 'required|numeric|min:1|max:9999999999',
            'descripcion' => 'required|string|max:150',
        ]);

        $cajas->retirar($caja, (float) $datos['monto'], 'Retiro: '.$datos['descripcion']);

        return redirect()->route('cajas.show', $caja)->with('success', 'Retiro registrado');
    }

    public function cerrar(Request $request, Caja $caja, CajaService $cajas): RedirectResponse
    {
        $datos = $request->validate([
            'efectivo_contado' => 'required|numeric|min:0|max:9999999999',
        ]);

        $cajas->cerrar($caja, (float) $datos['efectivo_contado']);

        return redirect()->route('cajas.show', $caja)->with('success', 'Caja cerrada');
    }
}
