<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Venta;
use App\Services\VentaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class ExportPDFController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:mostrar-venta')->only('exportPdfComprobanteVenta');
        $this->middleware('permission:ver-venta')->only('exportPdfVentaProducto');
    }

    public function exportPdfComprobanteVenta(Request $request)
    {
        try {
            $id = Crypt::decrypt($request->id);
        } catch (DecryptException) {
            abort(404);
        }

        $venta = Venta::with(['comprobante', 'cliente.persona.documento', 'productos', 'user'])->findOrFail($id);

        $empresa = Empresa::first();

        $pdf = Pdf::loadView('repdf.comprobante-venta', [
            'venta' => $venta,
            'empresa' => $empresa,

        ]);

        return $pdf->stream('venta-'.$venta->id);

    }

    public function exportPdfVentaProducto(Request $request, VentaService $ventas)
    {
        $fecIni = $request->input('fecIni');
        $fecFin = $request->input('fecFin');

        $pdf = Pdf::loadView('repdf.reporte_ventaxproducto', [
            'fecIni' => $fecIni,
            'fecFin' => $fecFin,
            'resumen' => $ventas->resumenPorProducto($fecIni, $fecFin),
            'empresa' => Empresa::first(),

        ]);

        return $pdf->stream('reporte-venta-producto-'.$fecIni.'-'.$fecFin);

    }
}
