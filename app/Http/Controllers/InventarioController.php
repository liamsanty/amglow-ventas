<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Ubicacione;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class InventarioController extends Controller
{
    public function __construct()
    {
        // Módulo sin terminar (punto 14): por ahora, quien edita productos
        $this->middleware('permission:editar-producto');
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): View
    {
        $producto = Producto::findOrfail($request->producto_id);
        $ubicaicones = Ubicacione::all();

        return view('inventario.create', compact('producto', 'ubicacicones'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
