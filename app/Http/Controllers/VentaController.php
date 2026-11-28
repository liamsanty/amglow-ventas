<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVentaRequest;
use App\Models\Cliente;
use App\Models\Comprobante;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\CajaService;
use App\Services\VentaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VentaController extends Controller
{
    public function __construct()
    {
        $this->exigirPermisos('venta', 'mostrar', ['showByDateRange']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $ventas = Venta::with(['comprobante', 'cliente.persona', 'user'])
            ->where('estado', 1)
            ->latest()
            ->get();

        return view('venta.index', compact('ventas'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(VentaService $ventas, CajaService $cajas): View
    {
        // Una opción por producto, con el mismo precio que usará el servidor al guardar
        // (punto 7: el join anterior repetía productos comprados varias veces a la misma hora)
        $productos = Producto::where('estado', 1)
            ->where('stock', '>', 0)
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'stock', 'img_path']);

        $precios = $ventas->preciosVigentes($productos->pluck('id')->all());
        $productos = $productos
            ->filter(fn (Producto $p) => isset($precios[$p->id]))
            ->each(fn (Producto $p) => $p->setAttribute('precio_venta', $precios[$p->id]))
            ->values();

        $clientes = Cliente::whereHas('persona', function ($query) {
            $query->where('estado', 1);
        })->get();
        $comprobantes = Comprobante::all();

        $cajaAbierta = $cajas->abierta();

        return view('venta.create', compact('productos', 'clientes', 'comprobantes', 'cajaAbierta'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreVentaRequest $request, VentaService $ventas): RedirectResponse
    {
        try {
            $ventas->registrar($request->datosVenta(), (int) $request->user()->id, [
                'producto_id' => $request->input('arrayidproducto', []),
                'cantidad' => $request->input('arraycantidad', []),
                'descuento' => $request->input('arraydescuento', []),
            ]);

            return redirect()->route('ventas.index')->with('success', 'Venta exitosa');

        } catch (ValidationException $e) {
            throw $e;
        } catch (\DomainException $e) {
            // Avisos de negocio (por ejemplo, falta stock): se muestran tal cual
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            // Errores técnicos: el detalle queda en el log, nunca en pantalla
            return back()->withInput()->with('error', 'Ocurrió un error al registrar la venta. No se guardó nada.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Venta $venta): View
    {
        return view('venta.show', compact('venta'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Venta $venta, VentaService $ventas): RedirectResponse
    {
        try {
            $ventas->anular($venta);
        } catch (\DomainException $e) {
            return redirect()->route('ventas.index')->with('error', $e->getMessage());
        }

        return redirect()->route('ventas.index')->with('success', 'Venta eliminada');
    }

    public function showByDateRange(Request $request)
    {

        $fecIni = $request->input('fecIni');
        $fecFin = $request->input('fecFin');

        $query = Venta::with(['comprobante', 'cliente.persona', 'user'])
            ->where('estado', 1)
            ->when($fecIni, fn ($q) => $q->whereDate('fecha_hora', '>=', $fecIni))
            ->when($fecFin, fn ($q) => $q->whereDate('fecha_hora', '<=', $fecFin))
            ->latest();
        $ventas = $query->get();

        return view('venta.index', compact('ventas'));
    }
}
