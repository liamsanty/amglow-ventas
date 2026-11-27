@extends('layouts.app')

@section('title', 'Caja')

@push('css')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Caja</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}"><i class="fas fa-home"></i> Inicio</a></li>
        <li class="breadcrumb-item active"><i class="fa-solid fa-cash-register"></i> Caja</li>
    </ol>

    <div class="mb-4">
        @if ($abierta)
            <div class="alert alert-success d-flex flex-wrap align-items-center gap-3">
                <span>
                    <strong>{{ $abierta->nombre }}</strong> está abierta desde
                    {{ $abierta->horaFec_abierto?->format('d-m-Y H:i') }} ({{ $abierta->user?->name }}).
                </span>
                <a href="{{ route('cajas.show', $abierta) }}" class="btn btn-success rounded-pill px-3 ms-auto">Ir a la caja abierta</a>
            </div>
        @else
            <div class="alert alert-warning d-flex flex-wrap align-items-center gap-3">
                <span>No hay caja abierta: no se pueden registrar ventas.</span>
                @can('abrir-caja')
                <a href="{{ route('cajas.create') }}" class="btn btn-primary rounded-pill px-3 ms-auto">Abrir caja</a>
                @endcan
            </div>
        @endif
    </div>

    <div class="card mb-4">
        <div class="card-header"><i class="fas fa-table me-1"></i> Historial de cajas</div>
        <div class="card-body table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Caja</th>
                        <th>Abrió</th>
                        <th>Apertura</th>
                        <th>Cierre</th>
                        <th class="text-end">Saldo inicial</th>
                        <th class="text-end">Efectivo esperado</th>
                        <th class="text-end">Efectivo contado</th>
                        <th class="text-end">Diferencia</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cajas as $caja)
                    @php($diferencia = $caja->saldo_esperado !== null && $caja->saldo_final !== null ? $caja->saldo_final - $caja->saldo_esperado : null)
                    <tr>
                        <td>{{ $caja->nombre }}</td>
                        <td>{{ $caja->user?->name }}</td>
                        <td>{{ $caja->horaFec_abierto?->format('d-m-Y H:i') }}</td>
                        <td>{{ $caja->estaAbierta() ? '' : $caja->horaFec_cerrado?->format('d-m-Y H:i') }}</td>
                        <td class="text-end">${{ number_format($caja->saldo_inicial, 0, ',', '.') }}</td>
                        <td class="text-end">{{ $caja->saldo_esperado !== null ? '$'.number_format($caja->saldo_esperado, 0, ',', '.') : '' }}</td>
                        <td class="text-end">{{ ! $caja->estaAbierta() && $caja->saldo_final !== null ? '$'.number_format($caja->saldo_final, 0, ',', '.') : '' }}</td>
                        <td class="text-end {{ $diferencia < 0 ? 'text-danger' : '' }}">
                            {{ $diferencia !== null ? '$'.number_format($diferencia, 0, ',', '.') : '' }}
                        </td>
                        <td>
                            @if ($caja->estaAbierta())
                            <span class="badge rounded-pill text-bg-success">Abierta</span>
                            @else
                            <span class="badge rounded-pill text-bg-secondary">Cerrada</span>
                            @endif
                        </td>
                        <td><a href="{{ route('cajas.show', $caja) }}" class="btn btn-light rounded-pill px-2">Ver</a></td>
                    </tr>
                    @empty
                    <tr><td colspan="10" class="text-center text-muted">Todavía no se ha abierto ninguna caja.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
