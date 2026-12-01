<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <title>@yield('title') - AmGlow</title>
        <link href="{{ asset('css/template.css') }}" rel="stylesheet" />
        <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    </head>
    <body>
        <div id="layoutError">
            <div id="layoutError_content">
                <main>
                    <div class="container">
                        <div class="row justify-content-center">
                            <div class="col-lg-6">
                                <div class="text-center mt-5">
                                    <h1 class="display-1">@yield('code')</h1>
                                    <p class="lead">@yield('message')</p>
                                    @hasSection('detail')
                                        <p>@yield('detail')</p>
                                    @endif
                                    {{-- Sin @auth: en un 404 la sesión no está cargada. El inicio manda al login si hace falta. --}}
                                    <a href="{{ url('/') }}">
                                        <i class="fas fa-arrow-left me-1"></i>
                                        Ir al inicio
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>
