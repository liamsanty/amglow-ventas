<div id="layoutSidenav_nav">
    <nav class="sb-sidenav accordion sb-sidenav-dark" id="sidenavAccordion">
        <div class="sb-sidenav-menu">
            <div class="nav">
                <div class="sb-sidenav-menu-heading">Inicio</div>
                <a class="nav-link" href="{{ route('panel') }}">
                    <div class="sb-nav-link-icon"><i class="fas fa-tachometer-alt fst-italic"></i></div>
                    Sistema Post Ventas Amglow
                </a>

                {{-- Cada enlace se muestra solo si el rol tiene el permiso (punto 19) --}}
                @canany(['ver-categoria', 'ver-marca', 'ver-producto', 'ver-cliente', 'ver-proveedore'])
                <div class="sb-sidenav-menu-heading">Maestros</div>
                @endcanany

                @can('ver-categoria')
                <a class="nav-link" href="{{ route('categorias.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-folder-open"></i></div>
                    Categorías
                </a>
                @endcan

                @can('ver-marca')
                <a class="nav-link" href="{{ route('marcas.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-tag"></i></div>
                    Marcas
                </a>
                @endcan

                @can('ver-producto')
                <a class="nav-link" href="{{ route('productos.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-cart-shopping"></i></div>
                    Productos
                </a>
                @endcan

                @can('ver-cliente')
                <a class="nav-link" href="{{ route('clientes.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-users-line"></i></div>
                    Clientes
                </a>
                @endcan

                @can('ver-proveedore')
                <a class="nav-link" href="{{ route('proveedores.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-handshake"></i></div>
                    Proveedores
                </a>
                @endcan

                @canany(['ver-venta', 'crear-venta', 'ver-compra', 'crear-compra', 'ver-caja', 'ver-inventario'])
                <div class="sb-sidenav-menu-heading">Procesos</div>
                @endcanany

                @canany(['ver-venta', 'crear-venta'])
                <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapseVentas"
                    aria-expanded="false" aria-controls="collapseVentas">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-cart-shopping"></i></div>
                    Ventas
                    <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
                </a>
                <div class="collapse" id="collapseVentas" aria-labelledby="headingOne"
                    data-bs-parent="#sidenavAccordion">
                    <nav class="sb-sidenav-menu-nested nav">
                        @can('ver-venta')
                        <a class="nav-link" href="{{ route('ventas.index') }}">Ver</a>
                        @endcan
                        @can('crear-venta')
                        <a class="nav-link" href="{{ route('ventas.create') }}">Crear</a>
                        @endcan
                    </nav>
                </div>
                @endcanany

                @canany(['ver-compra', 'crear-compra'])
                <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapseLayouts"
                    aria-expanded="false" aria-controls="collapseLayouts">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-clipboard-list"></i></div>
                    Compras
                    <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
                </a>
                <div class="collapse show" id="collapseLayouts" aria-labelledby="headingOne"
                    data-bs-parent="#sidenavAccordion">
                    <nav class="sb-sidenav-menu-nested nav">
                        @can('ver-compra')
                        <a class="nav-link" href="{{ route('compras.index') }}">Ver</a>
                        @endcan
                        @can('crear-compra')
                        <a class="nav-link" href="{{ route('compras.create') }}">Crear</a>
                        @endcan
                    </nav>
                </div>
                @endcanany

                @can('ver-caja')
                <a class="nav-link" href="{{ route('cajas.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-cash-register"></i></div>
                    Caja
                </a>
                @endcan

                @can('ver-inventario')
                <a class="nav-link" href="{{ route('inventario.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
                    Inventario
                </a>
                @endcan

                @canany(['ver-rol', 'ver-usuario'])
                <div class="sb-sidenav-menu-heading">ROLES Y PERMISOS</div>
                @endcanany
                @can('ver-rol')
                <a class="nav-link" href="{{ route('roles.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-user"></i></div>
                    Roles
                </a>
                @endcan
                @can('ver-usuario')
                <a class="nav-link" href="{{ route('users.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-person-circle-plus"></i></div>
                    Usuarios
                </a>
                @endcan
            </div>
        </div>
        <div class="sb-sidenav-footer">
            <div class="small">Bienvenido:</div>
            {{ auth()->user()->name }}
        </div>
    </nav>
</div>
