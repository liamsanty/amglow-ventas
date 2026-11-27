@extends('layouts.app')

@section('title', 'Crear usuario')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Crear usuario</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}"><i class="fa-solid fa-home"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('users.index') }}"><i class="fa-solid fa-person-circle-plus"></i> Usuarios</a></li>
        <li class="breadcrumb-item active">Crear usuario</li>
    </ol>

    <div class="container border border-3 border-primary rounded p-4 mt-3">
        <form action="{{ route('users.store') }}" method="post">
            @csrf
            @include('user.partials.campos', ['user' => null])

            <div class="col-12 text-center mt-3">
                <button type="submit" class="btn btn-primary rounded-pill px-4">Guardar</button>
            </div>
        </form>
    </div>
</div>
@endsection
