@extends('layouts.app')

@section('title', 'Abrir caja')

@push('css')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Abrir caja</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}"><i class="fas fa-home"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('cajas.index') }}"><i class="fa-solid fa-cash-register"></i> Caja</a></li>
        <li class="breadcrumb-item active">Abrir caja</li>
    </ol>

    <div class="container w-100 border border-3 border-primary rounded p-4 mt-3" style="max-width: 560px">
        <form action="{{ route('cajas.store') }}" method="post">
            @csrf
            <label for="saldo_inicial" class="form-label">Efectivo con el que empieza la caja:</label>
            <input type="number" name="saldo_inicial" id="saldo_inicial" min="0" step="1" class="form-control rounded-pill" value="{{ old('saldo_inicial', 0) }}">
            @error('saldo_inicial')
            <div class="text-danger small">{{ '*'.$message }}</div>
            @enderror
            <p class="text-muted small mt-2">Cuente los billetes y monedas que hay en la caja antes de empezar a vender.</p>
            <div class="text-center mt-3">
                <button type="submit" class="btn btn-primary shadow rounded-pill px-3">Abrir caja</button>
            </div>
        </form>
    </div>
</div>
@endsection
