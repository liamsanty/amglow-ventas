<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompraRequest;
use App\Models\Compra;
use App\Models\Comprobante;
use App\Models\Producto;
use App\Models\Proveedore;
use App\Services\CompraService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CompraController extends Controller
{
    public function __construct()
    {
        $this->exigirPermisos('compra', 'mostrar');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $compras = Compra::with('comprobante', 'proveedore.persona')
            ->where('estado', 1)
            ->latest()
            ->get();

        return view('compra.index', compact('compras'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $proveedores = Proveedore::whereHas('persona', function ($query) {
            $query->where('estado', 1);
        })->get();
        $comprobantes = Comprobante::all();
        $productos = Producto::where('estado', 1)->get();

        return view('compra.create', compact('proveedores', 'comprobantes', 'productos'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCompraRequest $request, CompraService $compras)
    {
        try {
            $compras->registrar($request->datosCompra(), [
                'producto_id' => $request->input('arrayidproducto', []),
                'cantidad' => $request->input('arraycantidad', []),
                'precio_compra' => $request->input('arrayprecioCompra', []),
                'precio_venta' => $request->input('arrayprecioVenta', []),
            ]);

            return redirect()->route('compras.index')
                ->with('success', 'Compra registrada correctamente');

        } catch (\Throwable $e) {
            report($e);

            // Punto 12: volver con los datos y un mensaje que sí se muestra
            return back()->withInput()->with('error', 'Error al registrar la compra. No se guardó nada.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Compra $compra): View
    {
        return view('compra.show', compact('compra'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Compra $compra, CompraService $compras): RedirectResponse
    {
        try {
            $compras->anular($compra);
        } catch (\DomainException $e) {
            return redirect()->route('compras.index')->with('error', $e->getMessage());
        }

        return redirect()->route('compras.index')->with('success', 'Compra eliminada');
    }
}
