@extends('layouts.app')

@section('title', 'Ajuste de inventario')

@push('css')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Ajuste de inventario</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}"><i class="fas fa-home"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('inventario.index') }}"><i class="fa-solid fa-boxes-stacked"></i> Inventario</a></li>
        <li class="breadcrumb-item"><a href="{{ route('inventario.kardex', $producto) }}">Kardex</a></li>
        <li class="breadcrumb-item active">Ajuste</li>
    </ol>

    <div class="container w-100 border border-3 border-primary rounded p-4 mt-3">
        <p class="mb-3">
            <strong>{{ $producto->codigo }} · {{ $producto->nombre }}</strong><br>
            Stock actual: {{ number_format($producto->stock, 0, ',', '.') }}
        </p>
        <p class="text-muted small">
            Úselo para corregir el stock después de un conteo físico, o por daño, pérdida o devolución.
            Las compras y las ventas ya mueven el stock solas.
        </p>

        <form action="{{ route('inventario.guardarAjuste', $producto) }}" method="post">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="sentido" class="form-label">Tipo de ajuste:</label>
                    <select name="sentido" id="sentido" class="form-select rounded-pill">
                        <option value="entrada" @selected(old('sentido') === 'entrada')>Entrada (suma al stock)</option>
                        <option value="salida" @selected(old('sentido') === 'salida')>Salida (resta del stock)</option>
                    </select>
                    @error('sentido')
                    <div class="text-danger small">{{ '*'.$message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="cantidad" class="form-label">Cantidad:</label>
                    <input type="number" name="cantidad" id="cantidad" min="1" step="1" class="form-control rounded-pill" value="{{ old('cantidad') }}">
                    @error('cantidad')
                    <div class="text-danger small">{{ '*'.$message }}</div>
                    @enderror
                </div>

                <div class="col-md-12">
                    <label for="motivo" class="form-label">Motivo:</label>
                    <input type="text" name="motivo" id="motivo" maxlength="150" class="form-control rounded-pill" placeholder="Ej. Conteo físico del 30 de noviembre" value="{{ old('motivo') }}">
                    @error('motivo')
                    <div class="text-danger small">{{ '*'.$message }}</div>
                    @enderror
                </div>

                <div class="col-12 text-center mt-3">
                    <button type="submit" class="btn btn-primary shadow rounded-pill px-3">Guardar ajuste</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
