@extends('layouts.app')

@section('title', 'Cambiar contraseña')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Cambiar contraseña</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}"><i class="fas fa-home"></i> Inicio</a></li>
        <li class="breadcrumb-item active">Cambiar contraseña</li>
    </ol>

    <div class="container border border-3 border-primary rounded p-4 mt-3" style="max-width: 540px">
        <p class="mb-3">Cuenta: <strong>{{ auth()->user()->email }}</strong></p>

        <form action="{{ route('password.update') }}" method="post">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <label for="current_password" class="form-label">Contraseña actual:</label>
                <input type="password" name="current_password" id="current_password" class="form-control rounded-pill" autocomplete="current-password" required>
                @error('current_password')
                <div class="text-danger small">{{ '*'.$message }}</div>
                @enderror
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Contraseña nueva (mínimo 8 caracteres):</label>
                <input type="password" name="password" id="password" class="form-control rounded-pill" autocomplete="new-password" required>
                @error('password')
                <div class="text-danger small">{{ '*'.$message }}</div>
                @enderror
            </div>
            <div class="mb-3">
                <label for="password_confirmation" class="form-label">Repita la contraseña nueva:</label>
                <input type="password" name="password_confirmation" id="password_confirmation" class="form-control rounded-pill" autocomplete="new-password" required>
            </div>
            <div class="text-center mt-4">
                <button type="submit" class="btn btn-primary shadow rounded-pill px-3">Cambiar contraseña</button>
            </div>
        </form>
    </div>
</div>
@endsection
