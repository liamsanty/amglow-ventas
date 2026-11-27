{{-- @extends('template') --}}
@extends('layouts.app')


@section('title','clientes')


@push('css')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" type="text/css">
@endpush

@section('content')

{{-- @if (session('success'))
<script>

    let message = "{{ session('success') }}";
    const Toast = Swal.mixin({
        toast: true,
        position: "top-end",
        showConfirmButton: false,
        timer: 1500,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    });

    Toast.fire({
        icon: "success",
        title: message
    });
</script> 
@endif --}}

<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Lista de Clientes</h1>
    <ol class="breadcrumb mb-4 d-flex">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}"><i class="fas fa-home"></i>Inicio</a></li>
        <li class="breadcrumb-item active"><i class="fa-solid fa-users-line"></i> Clientes</li>
    </ol>


    <div class="mb-4">
        <a href="{{route('clientes.create')}}">
            <button type="button" class="btn btn-primary shadow rounded-pill px-2">Añadir nuevo registro</button>
        </a>
    </div>


    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-table me-1"></i>
            Tabla Clientes    
        </div>
        
        <div class="card-body">
            <table id="datatablesSimple" class="table table-striped">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Dirección</th>
                    <th>Documento</th>
                    <th>Tipo de persona</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($clientes as $item)
                    <tr>
                    
                        <td>{{$item->persona->razon_social}}</td>
                        <td> {{$item->persona->direccion}}</td>
                        <td>
                            <p class="fw-normal mb-1">{{$item->persona->documento->tipo_documento}}</p>
                            <p class="text-muted mb-0">{{$item->persona->numero_documento}}</p>
                        </td>
                        <td>{{$item->persona->tipo_persona}}</td>
                        <td>
                            @if ($item->persona->estado == 1)
                                <span class="fw-bolder p-1 rounded-pill bg-success text-white">Activo</span>
                            @else
                                <span class="fw-bolder p-1 rounded-pill bg-danger text-white">Eliminado</span>
                            @endif 
                        </td>
                        <td>
                            <div class="d-flex gap-2">

                                <a href="{{ route('clientes.show', $item) }}" class="btn btn-light shadow rounded-pill px-2">Ver</a>

                                @can('editar-cliente')
                                <a href="{{ route('clientes.edit', $item) }}" class="btn btn-primary shadow rounded-pill px-2">Editar</a>
                                @endcan
                                
                                @can('eliminar-cliente')
                                @if ($item->persona->estado == 1)
                                <button type="button" class="btn btn-danger shadow rounded-pill px-2" data-bs-toggle="modal" data-bs-target="#confirmModal-{{$item->id}}">Eliminar</button>
                                @else
                                <button type="button" class="btn btn-success shadow rounded-pill px-2" data-bs-toggle="modal" data-bs-target="#confirmModal-{{$item->id}}">Restaurar</button>
                                @endif
                                @endcan
                            
                            </div>
                        </td>
                    </tr>
                <!-- Modal de confirmación-->
                <div class="modal fade" id="confirmModal-{{$item->id}}" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="exampleModalLabel">Mensaje de confirmación</h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                {{ $item->persona->estado == 1 ? '¿Seguro que quieres eliminar el cliente?' : '¿Seguro que quieres restaurar el cliente?' }}
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary shadow rounded-pill px-2" data-bs-dismiss="modal">Cerrar</button>
                                <form action="{{ route('clientes.destroy',['cliente'=>$item->persona->id]) }}" method="post">
                                    @method('DELETE')
                                    @csrf
                                    <button type="submit" class="btn btn-danger shadow rounded-pill px-2">Confirmar</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                    @endforeach
            </tbody>
        </table>
    </div>
</div>
</div>

@endsection


@push('js')
<script src="https://cdn.jsdelivr.net/npm/simple-datatables@latest" type="text/javascript"></script>
<script src="{{ asset('js/datatables-simple-demo.js') }}"></script>
@endpush




