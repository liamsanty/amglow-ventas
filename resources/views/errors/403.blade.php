@extends('layouts.app')

@section('title', 'Sin permiso')

@section('content')
<div class="container-fluid px-4">
    <div class="text-center mt-5">
        <h1 class="display-1">403</h1>
        <p class="lead">No tienes permiso para entrar aquí.</p>
        <p>Si lo necesitas, pídele al administrador que se lo agregue a tu rol.</p>
        <a href="{{ route('panel') }}"><i class="fas fa-arrow-left me-1"></i> Volver al inicio</a>
    </div>
</div>
@endsection
