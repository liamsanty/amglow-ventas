@extends('layouts.app')

@section('title', 'Inventario')

@push('css')
<link href="https://cdn.jsdelivr.net/npm/simple-datatables@10/dist/style.css" rel="stylesheet" type="text/css">
@endpush

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Inventario</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}"><i class="fas fa-home"></i> Inicio</a></li>
        <li class="breadcrumb-item active"><i class="fa-solid fa-boxes-stacked"></i> Inventario</li>
    </ol>

    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-bg-primary">
                <div class="card-body">
                    <div class="small">Valor del inventario (a costo)</div>
                    <div class="fs-3 fw-semibold">${{ number_format($valorTotal, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-bg-light">
                <div class="card-body">
                    <div class="small">Unidades en stock</div>
                    <div class="fs-3 fw-semibold">{{ number_format($productos->sum('stock'), 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-bg-warning">
                <div class="card-body">
                    <div class="small">Productos activos sin stock</div>
                    <div class="fs-3 fw-semibold">{{ $productos->where('estado', 1)->where('stock', 0)->count() }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-table me-1"></i> Existencias por producto
        </div>
        <div class="card-body">
            <table id="datatablesSimple" class="table table-striped">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Producto</th>
                        <th>Marca</th>
                        <th>Stock</th>
                        <th>Costo unitario</th>
                        <th>Valor</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($productos as $item)
                    <tr>
                        <td>{{ $item->codigo }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <x-foto-producto :ruta="$item->img_path" :alt="$item->nombre" />
                                <span>{{ $item->nombre }}</span>
                            </div>
                        </td>
                        <td>{{ $item->marca?->caracteristica?->nombre }}</td>
                        <td>{{ number_format($item->stock, 0, ',', '.') }}</td>
                        <td>${{ number_format($item->costo, 0, ',', '.') }}</td>
                        <td>${{ number_format($item->valor, 0, ',', '.') }}</td>
                        <td>
                            @if ($item->estado == 1)
                            <span class="badge rounded-pill text-bg-success">Activo</span>
                            @else
                            <span class="badge rounded-pill text-bg-danger">Inactivo</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <a href="{{ route('inventario.kardex', $item) }}" class="btn btn-light rounded-pill px-2">Kardex</a>
                                @can('ajustar-inventario')
                                <a href="{{ route('inventario.ajuste', $item) }}" class="btn btn-primary rounded-pill px-2">Ajustar</a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/simple-datatables@10" type="text/javascript"></script>
<script src="{{ asset('js/datatables-simple-demo.js') }}"></script>
@endpush
