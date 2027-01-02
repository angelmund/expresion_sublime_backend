<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\CategoriaController;
use App\Http\Controllers\Api\V1\ArticuloController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\UsuarioController;
use App\Http\Controllers\Api\V1\EstatusVentaController;
use App\Http\Controllers\Api\V1\TemporadasController;
use App\Http\Controllers\Api\V1\DisenosController;
use App\Http\Controllers\Api\V1\ContactoController;
use App\Http\Controllers\Api\V1\SucursalController;
use App\Http\Controllers\Api\V1\VentasController;

Route::middleware(['auth:sanctum', 'active', 'verified'])->get('/user', function (Request $request) {
    return $request->user()->load('roles');
});

Route::prefix('v1')->group(function () {
    // Rutas públicas
    Route::get('/categorias', [CategoriaController::class, 'index']);
    Route::get('/articulos', [ArticuloController::class, 'index']);
    Route::get('/articulos/{articulo}', [ArticuloController::class, 'show']);
    Route::get('/temporadas', [TemporadasController::class, 'index']);
    Route::get('/disenos', [DisenosController::class, 'index']);
    Route::get('/articulos-3d', [ArticuloController::class, 'disponibles3D']);
    Route::get('/storage-media/{path}', function (string $path) {
        $rutaLimpia = ltrim($path, '/');

        if (
            str_contains($rutaLimpia, '..') ||
            ! preg_match('#^(disenos|articulos)/[a-zA-Z0-9_\-/]+\.(png|jpg|jpeg|webp)$#i', $rutaLimpia)
        ) {
            abort(404);
        }

        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        if (! $disk->exists($rutaLimpia)) {
            abort(404);
        }

        return response()->file($disk->path($rutaLimpia), [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    })->where('path', '.*');

    Route::post('/contacto', [ContactoController::class, 'store'])
        ->middleware('throttle:5,1');
    Route::get('/sucursal/contacto', [SucursalController::class, 'contactoPublico']);

    // Rutas autenticadas para clientes (y empleados/admin) verificados
    Route::middleware(['auth:sanctum', 'active', 'verified'])->group(function () {
        Route::post('/pedidos', [VentasController::class, 'store']);
    });

    // Rutas privadas (Superadmin, Admin y Empleados)
    Route::middleware(['auth:sanctum', 'active', 'role:superadmin|admin|user', 'verified'])
        ->prefix('admin')
        ->group(function () {
            Route::get('/dashboard-stats', [DashboardController::class, 'index']);

            Route::post('/categorias', [CategoriaController::class, 'store']);
            Route::post('/categorias/{categoria}', [CategoriaController::class, 'update']);
            Route::delete('/categorias/{categoria}', [CategoriaController::class, 'destroy']);
            Route::post('/categorias/{categoria}/activar', [CategoriaController::class, 'activar']);

            Route::get('/articulos', [ArticuloController::class, 'index']);
            Route::post('/articulos', [ArticuloController::class, 'store']);
            Route::post('/articulos/{articulo}', [ArticuloController::class, 'update']);
            Route::delete('/articulos/{articulo}', [ArticuloController::class, 'destroy']);
            Route::post('/articulos/{articulo}/activar', [ArticuloController::class, 'activar']);

            Route::get('/usuarios', [UsuarioController::class, 'index']);
            Route::get('/roles', [UsuarioController::class, 'roles']);
            Route::post('/usuarios', [UsuarioController::class, 'store']);
            Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update']);
            Route::delete('/usuarios/{usuario}', [UsuarioController::class, 'destroy']);
            Route::post('/usuarios/{usuario}/activar', [UsuarioController::class, 'activar']);
            Route::post('/usuarios/{usuario}/desactivar', [UsuarioController::class, 'desactivar']);
            Route::post('/usuarios/{usuario}/reset-password', [UsuarioController::class, 'resetPassword']);
            Route::patch('/usuarios/{usuario}/role', [UsuarioController::class, 'toggleRole']);

            Route::get('/estatus-venta', [EstatusVentaController::class, 'index']);
            Route::post('/estatus-venta', [EstatusVentaController::class, 'store']);
            Route::put('/estatus-venta/{estatus_venta}', [EstatusVentaController::class, 'update']);
            Route::delete('/estatus-venta/{estatus_venta}', [EstatusVentaController::class, 'destroy']);
            Route::post('/estatus-venta/{estatus_venta}/activar', [EstatusVentaController::class, 'activar']);

            Route::get('/temporadas', [TemporadasController::class, 'index']);
            Route::post('/temporadas', [TemporadasController::class, 'store']);
            Route::put('/temporadas/{temporada}', [TemporadasController::class, 'update']);
            Route::delete('/temporadas/{temporada}', [TemporadasController::class, 'destroy']);
            Route::post('/temporadas/{temporada}/activar', [TemporadasController::class, 'activar']);

            Route::post('/disenos', [DisenosController::class, 'store']);
            Route::post('/disenos/{diseno}', [DisenosController::class, 'update']);
            Route::post('/disenos/bulk', [DisenosController::class, 'storeBulk']);
            Route::delete('/disenos/{diseno}', [DisenosController::class, 'destroy']);

            Route::get('/redes-sociales', [SucursalController::class, 'redesCatalogo']);
            Route::get('/sucursales', [SucursalController::class, 'index']);
            Route::post('/sucursales', [SucursalController::class, 'store']);
            Route::put('/sucursales/{sucursal}', [SucursalController::class, 'update']);
            Route::delete('/sucursales/{sucursal}', [SucursalController::class, 'destroy']);
            Route::post('/sucursales/{sucursal}/activar', [SucursalController::class, 'activar']);

            Route::get('/pedidos', [VentasController::class, 'index']);
            Route::get('/pedidos/{venta}', [VentasController::class, 'show']);
            Route::post('/pedidos', [VentasController::class, 'store']);
            Route::put('/pedidos/{venta}', [VentasController::class, 'update']);
        });
});