<nav class="sb-topnav navbar navbar-expand navbar-dark bg-dark" style="height: 65px;">
    <a href="{{ route('panel') }}"><img src="{{ asset('images/Logo2.png') }}" alt="AmGlow" style="margin: 5px 10px 0px 5px; width: 85px"></a>
    <!-- Mostrar u ocultar el menú lateral -->
    <button class="btn btn-link btn-sm order-1 order-lg-0 me-4 me-lg-0" id="sidebarToggle" href="#!"><i class="fas fa-bars"></i></button>
    <!-- Menú de la cuenta -->
    <ul class="navbar-nav ms-auto me-3 me-lg-4">
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" id="navbarDropdown" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="fas fa-user fa-fw"></i></a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                <li><a class="dropdown-item" href="{{ route('password.edit') }}">Cambiar contraseña</a></li>
                <li><hr class="dropdown-divider" /></li>
                <li>
                    <form action="{{ route('logout') }}" method="post">
                        @csrf
                        <button type="submit" class="dropdown-item">Cerrar sesión</button>
                    </form>
                </li>
            </ul>
        </li>
    </ul>
</nav>