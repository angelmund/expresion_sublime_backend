<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Articulo;
use App\Models\Categoria;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index()
    {
        try {
            $totalProductos = Articulo::count();
            $totalCategorias = Categoria::count();
            $totalUsuarios = User::count();
            $productosBajoStock = Articulo::where('stock', '<=', 5)->count();

            return response()->json([
                'total_productos'      => $totalProductos,
                'total_categorias'     => $totalCategorias,
                'total_usuarios'       => $totalUsuarios,
                'productos_bajo_stock' => $productosBajoStock,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al cargar estadísticas del dashboard: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al obtener las estadísticas. Intenta nuevamente.',
            ], 500);
        }
    }
}