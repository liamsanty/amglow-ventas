<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Pide el permiso del módulo según la acción del recurso:
     * index → ver-x, show → ver-x (o mostrar-x), create/store → crear-x,
     * edit/update → editar-x, destroy → eliminar-x.
     *
     * @param  array<int, string>  $otrasDeVer  otros métodos que solo consultan
     */
    protected function exigirPermisos(string $modulo, string $accionShow = 'ver', array $otrasDeVer = []): void
    {
        $this->middleware("permission:ver-{$modulo}")->only(['index', ...$otrasDeVer]);
        $this->middleware("permission:{$accionShow}-{$modulo}")->only('show');
        $this->middleware("permission:crear-{$modulo}")->only(['create', 'store']);
        $this->middleware("permission:editar-{$modulo}")->only(['edit', 'update']);
        $this->middleware("permission:eliminar-{$modulo}")->only('destroy');
    }
}
