{{-- Todos los permisos agrupados por módulo; $role es null al crear --}}
@php
    $nombresModulo = [
        'categoria' => 'Categorías', 'cliente' => 'Clientes', 'compra' => 'Compras',
        'marca' => 'Marcas', 'presentacione' => 'Presentaciones', 'producto' => 'Productos',
        'proveedore' => 'Proveedores', 'rol' => 'Roles', 'usuario' => 'Usuarios', 'venta' => 'Ventas',
    ];
    $marcados = array_map('intval', old('permission', $role?->permissions->pluck('id')->all() ?? []));
@endphp

<div class="col-12 mb-2">
    <label class="form-label">Permisos para el rol:</label>
    @error('permission')
        <small class="text-danger d-block">{{ '*'.$message }}</small>
    @enderror
</div>

<div class="row g-3 mb-4">
    @foreach ($modulos as $modulo => $permisos)
        <div class="col-sm-6 col-lg-3">
            <div class="border rounded p-2 h-100">
                <strong class="d-block mb-1">{{ $nombresModulo[$modulo] ?? ucfirst($modulo) }}</strong>
                @foreach ($permisos as $item)
                    <div class="form-check">
                        <input type="checkbox" name="permission[]" id="permiso-{{ $item->id }}" class="form-check-input"
                            value="{{ $item->id }}" @checked(in_array($item->id, $marcados, true))>
                        <label for="permiso-{{ $item->id }}" class="form-check-label">{{ $item->name }}</label>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
