{{-- Campos del formulario de usuario; $user es null al crear --}}
<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label">Nombre</label>
        <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $user?->name) }}" required>
        @error('name')<small class="text-danger">{{ '*'.$message }}</small>@enderror
    </div>

    <div class="col-md-6">
        <label for="email" class="form-label">Correo</label>
        <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $user?->email) }}" required>
        @error('email')<small class="text-danger">{{ '*'.$message }}</small>@enderror
    </div>

    <div class="col-md-6">
        <label for="password" class="form-label">Contraseña</label>
        <input type="password" name="password" id="password" class="form-control" autocomplete="new-password" @if(! $user) required @endif>
        @if ($user)<small class="text-muted">Déjala vacía para no cambiarla.</small>@endif
        @error('password')<small class="text-danger d-block">{{ '*'.$message }}</small>@enderror
    </div>

    <div class="col-md-6">
        <label for="password_confirmation" class="form-label">Repite la contraseña</label>
        <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" autocomplete="new-password" @if(! $user) required @endif>
    </div>

    <div class="col-md-6">
        <label for="role" class="form-label">Rol</label>
        <select name="role" id="role" class="form-select" required>
            <option value="">Selecciona un rol</option>
            @foreach ($roles as $rol)
                <option value="{{ $rol->name }}" @selected(old('role', $user?->getRoleNames()->first()) === $rol->name)>{{ $rol->name }}</option>
            @endforeach
        </select>
        @error('role')<small class="text-danger">{{ '*'.$message }}</small>@enderror
    </div>

    @if ($user)
        <div class="col-md-6">
            <label for="estado" class="form-label">Estado</label>
            <select name="estado" id="estado" class="form-select">
                <option value="1" @selected((string) old('estado', $user->estado) === '1')>Activo</option>
                <option value="0" @selected((string) old('estado', $user->estado) === '0')>Inactivo (no puede iniciar sesión)</option>
            </select>
            @error('estado')<small class="text-danger">{{ '*'.$message }}</small>@enderror
        </div>
    @endif
</div>
