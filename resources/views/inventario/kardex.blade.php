@extends('layouts.app')

@section('title', 'Kardex')

@push('css')
@endpush

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Kardex: {{ $producto->nombre }}</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}"><i class="fas fa-home"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('inventario.index') }}"><i class="fa-solid fa-boxes-stacked"></i> Inventario</a></li>
        <li class="breadcrumb-item active">Kardex</li>
    </ol>

    <div class="d-flex flex-wrap gap-3 align-items-center mb-4">
        <x-foto-producto :ruta="$producto->img_path" :alt="$producto->nombre" tam="72" />
        <div><strong>Código:</strong> {{ $producto->codigo }}</div>
        <div><strong>Stock actual:</strong> {{ number_format($producto->stock, 0, ',', '.') }}</div>
        @can('ajustar-inventario')
        <a href="{{ route('inventario.ajuste', $producto) }}" class="btn btn-primary rounded-pill px-2 ms-auto">Registrar ajuste</a>
        @endcan
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-table me-1"></i> Movimientos (más recientes primero)
        </div>
        <div class="card-body table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Detalle</th>
                        <th class="text-end">Entrada</th>
                        <th class="text-end">Salida</th>
                        <th class="text-end">Saldo</th>
                        <th class="text-end">Costo unitario</th>
                        <th>Usuario</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movimientos as $mov)
                    <tr>
                        <td>{{ $mov->created_at?->format('d-m-Y H:i') }}</td>
                        <td>{{ $mov->nombreTipo() }}</td>
                        <td>{{ $mov->descripcion_transaccion }}</td>
                        <td class="text-end text-success">{{ $mov->entrada ? number_format($mov->entrada, 0, ',', '.') : '' }}</td>
                        <td class="text-end text-danger">{{ $mov->salida ? number_format($mov->salida, 0, ',', '.') : '' }}</td>
                        <td class="text-end fw-semibold">{{ number_format($mov->saldo, 0, ',', '.') }}</td>
                        <td class="text-end">${{ number_format($mov->costo_unitario, 0, ',', '.') }}</td>
                        <td>{{ $mov->user?->name }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted">Este producto todavía no tiene movimientos.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
