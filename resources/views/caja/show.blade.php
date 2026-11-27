@extends('layouts.app')

@section('title', 'Caja')

@push('css')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush

@php($pesos = fn ($valor) => '$'.number_format((float) $valor, 0, ',', '.'))

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">{{ $caja->nombre }}</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}"><i class="fas fa-home"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('cajas.index') }}"><i class="fa-solid fa-cash-register"></i> Caja</a></li>
        <li class="breadcrumb-item active">{{ $caja->nombre }}</li>
    </ol>

    <p>
        Abrió {{ $caja->user?->name }} el {{ $caja->horaFec_abierto?->format('d-m-Y H:i') }}.
        @if ($caja->estaAbierta())
            <span class="badge rounded-pill text-bg-success">Abierta</span>
        @else
            Cerrada el {{ $caja->horaFec_cerrado?->format('d-m-Y H:i') }}.
            <span class="badge rounded-pill text-bg-secondary">Cerrada</span>
        @endif
    </p>
    @error('caja')
    <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="small text-muted">Saldo inicial</div>
                <div class="fs-4 fw-semibold">{{ $pesos($caja->saldo_inicial) }}</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="small text-muted">Ventas netas</div>
                <div class="fs-4 fw-semibold">{{ $pesos($resumen['total_ventas']) }}</div>
                @foreach ($metodos as $clave => $nombre)
                <div class="small">{{ $nombre }}: {{ $pesos($resumen['ventas'][$clave] - $resumen['anulaciones'][$clave]) }}</div>
                @endforeach
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100"><div class="card-body">
                <div class="small text-muted">Retiros</div>
                <div class="fs-4 fw-semibold">{{ $pesos($resumen['retiros']) }}</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 text-bg-primary"><div class="card-body">
                <div class="small">{{ $caja->estaAbierta() ? 'Efectivo que debe haber' : 'Efectivo esperado / contado' }}</div>
                @if ($caja->estaAbierta())
                <div class="fs-4 fw-semibold">{{ $pesos($resumen['efectivo_esperado']) }}</div>
                @else
                <div class="fs-4 fw-semibold">{{ $pesos($caja->saldo_esperado) }} / {{ $pesos($caja->saldo_final) }}</div>
                <div class="small">Diferencia: {{ $pesos($caja->saldo_final - $caja->saldo_esperado) }}</div>
                @endif
            </div></div>
        </div>
    </div>

    @if ($caja->estaAbierta())
    <div class="row g-3 mb-4">
        @can('abrir-caja')
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">Registrar retiro de efectivo</div>
                <div class="card-body">
                    <form action="{{ route('cajas.retirar', $caja) }}" method="post" class="row g-2">
                        @csrf
                        <div class="col-md-4">
                            <input type="number" name="monto" min="1" step="1" class="form-control rounded-pill" placeholder="Monto" value="{{ old('monto') }}">
                        </div>
                        <div class="col-md-8">
                            <input type="text" name="descripcion" maxlength="150" class="form-control rounded-pill" placeholder="Motivo (ej. pago a proveedor)" value="{{ old('descripcion') }}">
                        </div>
                        @error('monto')<div class="col-12 text-danger small">{{ '*'.$message }}</div>@enderror
                        @error('descripcion')<div class="col-12 text-danger small">{{ '*'.$message }}</div>@enderror
                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-secondary rounded-pill px-3">Registrar retiro</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endcan
        @can('cerrar-caja')
        <div class="col-md-6">
            <div class="card h-100 border-danger">
                <div class="card-header">Cerrar caja</div>
                <div class="card-body">
                    <form action="{{ route('cajas.cerrar', $caja) }}" method="post" class="row g-2" id="form-cerrar-caja">
                        @csrf
                        <div class="col-md-6">
                            <input type="number" name="efectivo_contado" min="0" step="1" class="form-control rounded-pill" placeholder="Efectivo contado" value="{{ old('efectivo_contado') }}">
                        </div>
                        <div class="col-md-6 text-end">
                            <button type="button" class="btn btn-danger rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modal-cerrar-caja">Cerrar caja</button>
                        </div>
                        @error('efectivo_contado')<div class="col-12 text-danger small">{{ '*'.$message }}</div>@enderror
                        <div class="col-12 small text-muted">Cuente el efectivo de la caja; el sistema calcula la diferencia con lo esperado.</div>
                    </form>

                    <div class="modal fade" id="modal-cerrar-caja" tabindex="-1" aria-labelledby="titulo-cerrar-caja" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h1 class="modal-title fs-5" id="titulo-cerrar-caja">Cerrar caja</h1>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cancelar"></button>
                                </div>
                                <div class="modal-body">
                                    ¿Cerrar la caja? Después no se podrán registrar ventas hasta abrir otra.
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                                    <button type="submit" form="form-cerrar-caja" class="btn btn-danger rounded-pill">Sí, cerrar caja</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endcan
    </div>
    @endif

    <div class="card mb-4">
        <div class="card-header"><i class="fas fa-table me-1"></i> Movimientos (más recientes primero)</div>
        <div class="card-body table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Detalle</th>
                        <th>Método</th>
                        <th class="text-end">Monto</th>
                        <th>Usuario</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movimientos as $mov)
                    <tr>
                        <td>{{ $mov->created_at?->format('d-m-Y H:i') }}</td>
                        <td>{{ ['VENTA' => 'Venta', 'RETIRO' => 'Retiro', 'ANULACION' => 'Venta anulada'][$mov->tipo] ?? $mov->tipo }}</td>
                        <td>
                            @if ($mov->venta_id)
                            <a href="{{ route('ventas.show', $mov->venta_id) }}">{{ $mov->descripcion }}</a>
                            @else
                            {{ $mov->descripcion }}
                            @endif
                        </td>
                        <td>{{ $metodos[$mov->metodo_pago] ?? $mov->metodo_pago }}</td>
                        <td class="text-end {{ $mov->tipo === 'VENTA' ? 'text-success' : 'text-danger' }}">
                            {{ $mov->tipo === 'VENTA' ? '' : '−' }}{{ $pesos($mov->monto) }}
                        </td>
                        <td>{{ $mov->user?->name }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center text-muted">Sin movimientos todavía.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
