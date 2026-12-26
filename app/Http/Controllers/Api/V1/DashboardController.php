<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Articulo;
use App\Models\Categoria;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        if (!Auth::check() || !Auth::user()->activo || !Auth::user()->hasAnyRole(['admin', 'user'])) {
            return response()->json(['status' => false, 'message' => 'No autorizado'], 403);
        }
        $totalProductos = Articulo::count();
        $totalCategorias = Categoria::count();
        $totalUsuarios = User::count();
        $productosBajoStock = Articulo::where('stock', '<=', 5)->count();

        return response()->json([
            'total_productos' => $totalProductos,
            'total_categorias' => $totalCategorias,
            'total_usuarios' => $totalUsuarios,
            'productos_bajo_stock' => $productosBajoStock,
        ]);
    }
}