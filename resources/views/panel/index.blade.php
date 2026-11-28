@extends('layouts.app')


@section('title', 'Panel')

@push('css')

@endpush

@section('content')  
    <div class="container-fluid px-4">
        <h1 class="h3 mb-0 text-center fst-italic" style="color:pink; font-size: 5.5rem" >Panel Principal - Amglow</h1>
        <ol class="breadcrumb mb-4">
            <li class="breadcrumb-item active fst-italic" style="color: black; font-size: 1.5rem">Modulos & Procesos</li>
        </ol>
        <div class="row">
            {{-- Cada tarjeta se muestra solo si el rol tiene el permiso (punto 19) --}}
            @foreach ([
                ['ver-categoria', 'categorias.index', 'Categorías', 'text-bg-primary'],
                ['ver-marca', 'marcas.index', 'Marcas', 'text-bg-success'],
                ['ver-producto', 'productos.index', 'Productos', 'text-bg-danger'],
                ['ver-cliente', 'clientes.index', 'Clientes', 'text-bg-secondary'],
                ['ver-proveedore', 'proveedores.index', 'Proveedores', 'text-bg-info'],
                ['ver-caja', 'cajas.index', 'Caja', 'text-bg-success'],
                ['ver-inventario', 'inventario.index', 'Inventario', 'text-bg-primary'],
            ] as [$permiso, $ruta, $titulo, $color])
                @can($permiso)
                <div class="col-xl-3 col-md-6">
                    <div class="card {{ $color }} mb-4">
                        <a class="card-body d-flex align-items-center justify-content-between text-white text-decoration-none"
                            style="align-content: center" href="{{ route($ruta) }}">{{ $titulo }}</a>
                    </div>
                </div>
                @endcan
            @endforeach

            @foreach ([
                ['venta', 'ventas', 'Ventas', 'text-bg-dark'],
                ['compra', 'compras', 'Compras', 'text-bg-warning'],
            ] as [$modulo, $rutas, $titulo, $color])
                @canany(["ver-{$modulo}", "crear-{$modulo}"])
                <div class="col-xl-3 col-md-6">
                    <div class="card {{ $color }} mb-4">
                        <span class="card-body d-flex align-items-center justify-content-between text-white">{{ $titulo }}</span>
                        <nav class="sb-sidenav-menu-nested nav">
                            @can("ver-{$modulo}")
                            <a class="nav-link text-white" href="{{ route("{$rutas}.index") }}">Ver</a>
                            @endcan
                            @can("crear-{$modulo}")
                            <a class="nav-link text-white" href="{{ route("{$rutas}.create") }}">Crear</a>
                            @endcan
                        </nav>
                    </div>
                </div>
                @endcanany
            @endforeach
        </div>

        @php($pesos = fn ($valor) => '$'.number_format((float) $valor, 0, ',', '.'))

        {{-- Indicadores (punto 30): cada bloque solo si el rol tiene el permiso --}}
        <div class="row g-3 mb-4">
            @isset($ventasHoy)
            <div class="col-xl-3 col-md-6">
                <div class="card border-dark h-100">
                    <div class="card-body">
                        <div class="text-muted small">Ventas de hoy</div>
                        <div class="fs-3 fw-bold">{{ $pesos($ventasHoy->monto) }}</div>
                        <div class="small">{{ $ventasHoy->cantidad }} {{ $ventasHoy->cantidad == 1 ? 'venta' : 'ventas' }}</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card border-dark h-100">
                    <div class="card-body">
                        <div class="text-muted small">Ventas del mes</div>
                        <div class="fs-3 fw-bold">{{ $pesos($ventasMes->monto) }}</div>
                        <div class="small">{{ $ventasMes->cantidad }} {{ $ventasMes->cantidad == 1 ? 'venta' : 'ventas' }}</div>
                    </div>
                </div>
            </div>
            @endisset

            @can('ver-caja')
            <div class="col-xl-3 col-md-6">
                <div class="card {{ $caja ? 'border-success' : 'border-danger' }} h-100">
                    <div class="card-body">
                        <div class="text-muted small">Caja</div>
                        @if ($caja)
                            <div class="fs-3 fw-bold">{{ $pesos($efectivoEnCaja) }}</div>
                            <div class="small">Efectivo esperado · <a href="{{ route('cajas.show', $caja) }}">{{ $caja->nombre }}</a></div>
                        @else
                            <div class="fs-5 fw-bold text-danger">Sin caja abierta</div>
                            <div class="small">No se puede vender hasta abrir una.
                                @can('abrir-caja')<a href="{{ route('cajas.create') }}">Abrir caja</a>@endcan
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            @endcan

            @isset($stockBajo)
            <div class="col-xl-3 col-md-6">
                <div class="card {{ $stockBajo->isEmpty() ? 'border-success' : 'border-warning' }} h-100">
                    <div class="card-body">
                        <div class="text-muted small">Productos por agotarse (stock {{ $stockBajoLimite }} o menos)</div>
                        <div class="fs-3 fw-bold">{{ $stockBajo->count() }}</div>
                        @if ($stockBajo->isNotEmpty())
                            <div class="small">
                                @foreach ($stockBajo->take(3) as $producto)
                                    {{ $producto->nombre }} ({{ $producto->stock }})@if (! $loop->last), @endif
                                @endforeach
                                @if ($stockBajo->count() > 3) y {{ $stockBajo->count() - 3 }} más @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            @endisset
        </div>

        @isset($masVendidos)
        <div class="row g-3 mb-4">
            <div class="col-xl-6">
                <div class="card h-100">
                    <div class="card-header"><i class="fa-solid fa-ranking-star me-1"></i> Más vendidos del mes</div>
                    <div class="card-body table-responsive">
                        @if ($masVendidos->isEmpty())
                            <p class="text-muted mb-0">Todavía no hay ventas este mes.</p>
                        @else
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Producto</th><th class="text-end">Unidades</th><th class="text-end">Neto</th></tr></thead>
                            <tbody>
                                @foreach ($masVendidos as $fila)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <x-foto-producto :ruta="$fila->img_path" :alt="$fila->producto" tam="32" />
                                            <span>{{ $fila->producto }}</span>
                                        </div>
                                    </td>
                                    <td class="text-end">{{ number_format($fila->total_cantidad, 0, ',', '.') }}</td>
                                    <td class="text-end">{{ $pesos($fila->total_neto) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="card h-100">
                    <div class="card-header"><i class="fa-solid fa-receipt me-1"></i> Últimas ventas</div>
                    <div class="card-body table-responsive">
                        @if ($ultimasVentas->isEmpty())
                            <p class="text-muted mb-0">No hay ventas registradas.</p>
                        @else
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Fecha</th><th>Cliente</th><th>Vendedor</th><th class="text-end">Total</th></tr></thead>
                            <tbody>
                                @foreach ($ultimasVentas as $venta)
                                <tr>
                                    <td>
                                        @can('mostrar-venta')
                                            <a href="{{ route('ventas.show', $venta) }}">{{ \Carbon\Carbon::parse($venta->fecha_hora)->format('d-m-Y H:i') }}</a>
                                        @else
                                            {{ \Carbon\Carbon::parse($venta->fecha_hora)->format('d-m-Y H:i') }}
                                        @endcan
                                    </td>
                                    <td>{{ $venta->cliente?->persona?->razon_social }}</td>
                                    <td>{{ $venta->user?->name }}</td>
                                    <td class="text-end">{{ $pesos($venta->total) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endisset
    </div>
@endsection
