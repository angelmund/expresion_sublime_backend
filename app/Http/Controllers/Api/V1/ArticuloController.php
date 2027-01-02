<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Articulo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ArticuloController extends Controller
{
    public function index()
    {
        // Esta ruta es pública y también la usa /admin, por eso se diferencia la respuesta según el rol
        if (Auth::check() && Auth::user()->activo && Auth::user()->hasAnyRole(['superadmin', 'admin', 'user'])) {
            $articulos = Articulo::with(['categoria', 'medidas'])->get();

            $articulos->transform(function ($articulo) {
                if ($articulo->imagen) {
                    $articulo->imagen = asset('storage/' . $articulo->imagen);
                }
                return $articulo;
            });

            return response()->json($articulos);
        }

        $articulos = Articulo::select(
            'id',
            'nombre',
            'descripcion',
            'precio_base',
            'precio_descuento',
            'stock',
            'activo',
            'imagen',
            'categoria_id'
        )
            ->where('activo', true)
            ->with([
                'categoria:id,nombre',
                'medidas:id,nombre',
            ])
            ->get();

        $articulos->transform(function ($articulo) {
            if ($articulo->imagen) {
                $articulo->imagen = asset('storage/' . $articulo->imagen);
            }
            return $articulo;
        });

        return response()->json($articulos);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'           => 'required|string|max:255',
            'precio_base'      => 'required|numeric|gt:0',
            'precio_descuento' => 'nullable|numeric|gte:0',
            'categoria'        => 'required|exists:categorias,id',
            'imagen_muestra'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $rutaImagenNueva = null;

        DB::beginTransaction();

        try {
            $data = $request->only(['nombre', 'precio_base', 'precio_descuento', 'descripcion']);
            $data['categoria_id'] = $request->categoria;
            $data['activo'] = filter_var($request->activo, FILTER_VALIDATE_BOOLEAN);

            if ($request->hasFile('imagen_muestra')) {
                $rutaImagenNueva = $request->file('imagen_muestra')->store('productos', 'public');
                $data['imagen'] = $rutaImagenNueva;
            }

            $articulo = Articulo::create($data);

            DB::commit();

            return response()->json([
                'status'   => true,
                'message'  => 'Producto creado con éxito',
                'articulo' => $articulo,
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($rutaImagenNueva) {
                Storage::disk('public')->delete($rutaImagenNueva);
            }

            Log::error('Error al crear artículo: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al crear el producto. Intenta nuevamente.',
            ], 500);
        }
    }

    public function show(Articulo $articulo)
    {
        $articulo->load([
            'categoria:id,nombre',
            'medidas:id,articulo_id,nombre',
        ]);

        return response()->json([
            'status'   => true,
            'articulo' => $articulo,
        ], 200);
    }

    public function update(Request $request, Articulo $articulo)
    {
        $request->validate([
            'nombre'           => 'sometimes|required|string|max:255',
            'precio_base'      => 'required|numeric|gt:0',
            'precio_descuento' => 'nullable|numeric|gte:0',
            'categoria'        => 'sometimes|required|exists:categorias,id',
            'imagen_muestra'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $rutaImagenNueva = null;
        $rutaImagenAnterior = $articulo->imagen;

        DB::beginTransaction();

        try {
            $data = $request->only(['nombre', 'precio_base', 'precio_descuento', 'descripcion']);
            if ($request->has('categoria')) {
                $data['categoria_id'] = $request->categoria;
            }
            if ($request->has('activo')) {
                $data['activo'] = filter_var($request->activo, FILTER_VALIDATE_BOOLEAN);
            }

            if ($request->hasFile('imagen_muestra')) {
                $rutaImagenNueva = $request->file('imagen_muestra')->store('productos', 'public');
                $data['imagen'] = $rutaImagenNueva;
            }

            $articulo->update($data);

            DB::commit();

            // Borrar la imagen anterior solo si el update en BD sí se confirmó
            if ($rutaImagenNueva && $rutaImagenAnterior) {
                Storage::disk('public')->delete(str_replace('storage/', '', $rutaImagenAnterior));
            }

            return response()->json([
                'status'   => true,
                'message'  => 'Producto actualizado correctamente',
                'articulo' => $articulo,
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($rutaImagenNueva) {
                Storage::disk('public')->delete($rutaImagenNueva);
            }

            Log::error("Error al actualizar artículo {$articulo->id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al actualizar el producto. Intenta nuevamente.',
            ], 500);
        }
    }

    public function destroy(Articulo $articulo)
    {
        DB::beginTransaction();

        try {
            $imagenAnterior = $articulo->imagen;

            $articulo->activo = false;
            $articulo->save();

            DB::commit();

            if ($imagenAnterior) {
                Storage::disk('public')->delete($imagenAnterior);
            }

            return response()->json([
                'status'  => true,
                'message' => 'Producto eliminado correctamente',
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al desactivar artículo {$articulo->id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al eliminar el producto. Intenta nuevamente.',
            ], 500);
        }
    }

    public function activar(Articulo $articulo)
    {
        DB::beginTransaction();

        try {
            $articulo->activo = true;
            $articulo->save();

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Producto activado correctamente',
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al activar artículo {$articulo->id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al activar el producto. Intenta nuevamente.',
            ], 500);
        }
    }

    public function disponibles3D()
    {
        $articulos = Articulo::with([
            'categoria:id,nombre',
            'medidas:id,nombre',
        ])
            ->where('activo', true)
            ->whereHas('categoria', function ($q) {
                $q->whereIn('nombre', ['Taza', 'Termo', 'Lámina', 'Lamina', 'Placa']);
            })
            ->orderBy('id')
            ->get()
            ->map(function ($art) {
                $catLower = mb_strtolower($art->categoria?->nombre ?? '');
                $modelo3d = match (true) {
                    str_contains($catLower, 'termo') => 'termo-20oz',
                    str_contains($catLower, 'lámina') || str_contains($catLower, 'lamina') || str_contains($catLower, 'placa') => 'lamina-aluminio',
                    default => 'taza-11oz',
                };

                return [
                    'id'               => $art->id,
                    'nombre'           => $art->nombre,
                    'descripcion'      => $art->descripcion,
                    'precio_base'      => (float) $art->precio_base,
                    'precio_descuento' => $art->precio_descuento ? (float) $art->precio_descuento : null,
                    'precio_final'     => (float) ($art->precio_descuento ?? $art->precio_base),
                    'stock'            => $art->stock,
                    'categoria_id'     => $art->categoria_id,
                    'categoria_nombre' => $art->categoria?->nombre,
                    'modelo_3d'        => $modelo3d,
                    'medidas'          => $art->medidas->map(fn ($m) => [
                        'id'     => $m->id,
                        'nombre' => $m->nombre,
                    ])->values(),
                ];
            });

        return response()->json($articulos);
    }
}