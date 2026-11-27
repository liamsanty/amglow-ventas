<?php

use App\Http\Controllers\CajaController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\ExportPDFController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\MarcaController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VentaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Todas estas rutas requieren sesión iniciada
Route::middleware(['auth', 'activo'])->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('panel');

    Route::resource('categorias', CategoriaController::class)->except('show');
    Route::resource('marcas', MarcaController::class)->except('show');
    Route::resource('productos', ProductoController::class)->except('show');
    Route::post('productos/reporte', [ProductoController::class, 'reporte_productos'])->name('productos.reporte');
    Route::resource('clientes', ClienteController::class);
    Route::resource('proveedores', ProveedorController::class)->except('show');
    Route::resource('compras', CompraController::class)->except('edit', 'update');
    Route::resource('ventas', VentaController::class)->except('edit', 'update');
    Route::resource('users', UserController::class)->except('show');
    Route::resource('roles', RoleController::class)->except('show');
    // Route::resource('profiles',profileController::class )->only('index', 'update');
    Route::resource('cajas', CajaController::class)->only('index', 'create', 'store', 'show');
    Route::post('cajas/{caja}/retiro', [CajaController::class, 'retirar'])->name('cajas.retirar');
    Route::post('cajas/{caja}/cerrar', [CajaController::class, 'cerrar'])->name('cajas.cerrar');

    Route::get('inventario', [InventarioController::class, 'index'])->name('inventario.index');
    Route::get('inventario/{producto}/kardex', [InventarioController::class, 'kardex'])->name('inventario.kardex');
    Route::get('inventario/{producto}/ajuste', [InventarioController::class, 'ajuste'])->name('inventario.ajuste');
    Route::post('inventario/{producto}/ajuste', [InventarioController::class, 'guardarAjuste'])->name('inventario.guardarAjuste');

    Route::post('/ventas/date', [VentaController::class, 'showByDateRange'])->name('venta.showByDateRange');

    Route::get('/export-pdf-comprobante-venta/{id}', [ExportPDFController::class, 'exportPdfComprobanteVenta'])
        ->name('export.pdf-comprobante-venta');

    Route::get('/export-pdf-venta-producto', [ExportPDFController::class, 'exportPdfVentaProducto'])
        ->name('export.pdf-venta-producto');

    // Cambio de contraseña: solo de la cuenta con sesión iniciada
    Route::get('/forgot/password', [UserController::class, 'showForgotPassword'])->name('showForgotPassword');
    Route::post('/edit/password', [UserController::class, 'editPassword'])->name('editPassword');
    Route::post('/update/password', [UserController::class, 'updatePassword'])->name('updatePassword');
});

// dd(view()->exists('pdf.comprobante-venta'));

Route::get('/login', [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1')->name('login.login');
Route::get('/logout', [LogoutController::class, 'logout'])->name('logout');

// Reportes

Route::get('/401', function () {
    return view('pages.401');
});

Route::get('/404', function () {
    return view('pages.404');
});

Route::get('/500', function () {
    return view('pages.500');
});
