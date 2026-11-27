@extends('layouts.app')

@section('title', 'Ver cliente')

@section('content')
@php($pesos = fn ($valor) => '$'.number_format((float) $valor, 0, ',', '.'))
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">{{ $cliente->persona->razon_social }}</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}"><i class="fas fa-home"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('clientes.index') }}">Clientes</a></li>
        <li class="breadcrumb-item active">Ver cliente</li>
    </ol>

    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="fa-solid fa-user me-1"></i> Datos</span>
                    @can('editar-cliente')
                    <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-sm btn-primary rounded-pill px-3">Editar</a>
                    @endcan
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Tipo de persona</dt>
                        <dd class="col-sm-8">{{ ucfirst(strtolower($cliente->persona->tipo_persona)) }}</dd>
                        <dt class="col-sm-4">Documento</dt>
                        <dd class="col-sm-8">{{ $cliente->persona->documento?->tipo_documento }} {{ $cliente->persona->numero_documento }}</dd>
                        <dt class="col-sm-4">Dirección</dt>
                        <dd class="col-sm-8">{{ $cliente->persona->direccion }}</dd>
                        <dt class="col-sm-4">Estado</dt>
                        <dd class="col-sm-8">
                            @if ($cliente->persona->estado == 1)
                                <span class="badge bg-success">Activo</span>
                            @else
                                <span class="badge bg-danger">Eliminado</span>
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100 border-dark">
                <div class="card-body">
                    <div class="text-muted small">Total comprado (ventas activas)</div>
                    <div class="fs-3 fw-bold">{{ $pesos($totalComprado) }}</div>
                    <div class="small">{{ $ventas->where('estado', 1)->count() }} compras</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><i class="fas fa-table me-1"></i> Compras del cliente</div>
        <div class="card-body table-responsive">
            @if ($ventas->isEmpty())
                <p class="text-muted mb-0">Este cliente todavía no tiene compras.</p>
            @else
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Comprobante</th>
                        <th>Vendedor</th>
                        <th class="text-end">Total</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($ventas as $venta)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($venta->fecha_hora)->format('d-m-Y H:i') }}</td>
                        <td>
                            @can('mostrar-venta')
                                <a href="{{ route('ventas.show', $venta) }}">{{ $venta->comprobante?->tipo_comprobante }} {{ $venta->numero_comprobante }}</a>
                            @else
                                {{ $venta->comprobante?->tipo_comprobante }} {{ $venta->numero_comprobante }}
                            @endcan
                        </td>
                        <td>{{ $venta->user?->name }}</td>
                        <td class="text-end">{{ $pesos($venta->total) }}</td>
                        <td>
                            @if ($venta->estado == 1)
                                <span class="badge bg-success">Activa</span>
                            @else
                                <span class="badge bg-secondary">Anulada</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>
</div>
@endsection
