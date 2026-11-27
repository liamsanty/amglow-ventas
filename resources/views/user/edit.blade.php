@extends('layouts.app')

@section('title', 'Editar usuario')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Editar usuario</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}"><i class="fa-solid fa-home"></i> Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('users.index') }}"><i class="fa-solid fa-person-circle-plus"></i> Usuarios</a></li>
        <li class="breadcrumb-item active">Editar usuario</li>
    </ol>

    <div class="container border border-3 border-primary rounded p-4 mt-3">
        <form action="{{ route('users.update', ['user' => $user]) }}" method="post">
            @method('PATCH')
            @csrf
            @include('user.partials.campos', ['user' => $user])

            <div class="col-12 text-center mt-3">
                <button type="submit" class="btn btn-primary rounded-pill px-4">Actualizar</button>
                <a href="{{ route('users.index') }}" class="btn btn-secondary rounded-pill px-4">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection
