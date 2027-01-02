<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CategoriaController extends Controller
{
    public function index()
    {
        // Esta ruta es pública y también la usa /admin, por eso se diferencia la respuesta según el rol
        if (Auth::check() && Auth::user()->activo && Auth::user()->hasAnyRole(['superadmin', 'admin', 'user'])) {
            $categorias = Categoria::select('id', 'nombre', 'descripcion', 'activo', 'slug', 'imagen')->get();
        } else {
            $categorias = Categoria::select('id', 'nombre', 'descripcion', 'activo', 'slug', 'imagen')
                ->where('activo', true)
                ->get();
        }

        $categorias->transform(function ($categoria) {
            if ($categoria->imagen) {
                $categoria->imagen = asset('storage/' . $categoria->imagen);
            }
            return $categoria;
        });

        return response()->json($categorias);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'      => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'imagen'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
        ]);

        $rutaImagenNueva = null;

        DB::beginTransaction();

        try {
            $data = $request->only(['nombre', 'descripcion']);
            $data['activo'] = filter_var($request->activo, FILTER_VALIDATE_BOOLEAN);
            $data['slug'] = Str::slug($request->nombre);

            if ($request->hasFile('imagen')) {
                $rutaImagenNueva = $request->file('imagen')->store('categorias', 'public');
                $data['imagen'] = $rutaImagenNueva;
            }

            $categoria = Categoria::create($data);

            DB::commit();

            return response()->json([
                'status'    => true,
                'message'   => 'Categoría creada con éxito',
                'categoria' => $categoria,
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($rutaImagenNueva) {
                Storage::disk('public')->delete($rutaImagenNueva);
            }

            Log::error('Error al crear categoría: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al crear la categoría. Intenta nuevamente.',
            ], 500);
        }
    }

    public function show(Categoria $categoria)
    {
        return response()->json([
            'status'    => true,
            'categoria' => $categoria,
        ], 200);
    }

    public function update(Request $request, Categoria $categoria)
    {
        $request->validate([
            'nombre'      => 'sometimes|required|string|max:255',
            'descripcion' => 'nullable|string',
            'imagen'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
        ]);

        $rutaImagenNueva = null;
        $rutaImagenAnterior = $categoria->imagen;

        DB::beginTransaction();

        try {
            $data = $request->only(['nombre', 'descripcion']);
            if ($request->has('activo')) {
                $data['activo'] = filter_var($request->activo, FILTER_VALIDATE_BOOLEAN);
            }
            $data['slug'] = Str::slug($request->nombre ?? $categoria->nombre);

            if ($request->hasFile('imagen')) {
                $rutaImagenNueva = $request->file('imagen')->store('categorias', 'public');
                $data['imagen'] = $rutaImagenNueva;
            }

            $categoria->update($data);

            DB::commit();

            // Borrar la imagen anterior solo si el update en BD sí se confirmó
            if ($rutaImagenNueva && $rutaImagenAnterior) {
                Storage::disk('public')->delete(str_replace('storage/', '', $rutaImagenAnterior));
            }

            return response()->json([
                'status'    => true,
                'message'   => 'Categoría actualizada correctamente',
                'categoria' => $categoria,
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($rutaImagenNueva) {
                Storage::disk('public')->delete($rutaImagenNueva);
            }

            Log::error("Error al actualizar categoría {$categoria->id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al actualizar la categoría. Intenta nuevamente.',
            ], 500);
        }
    }

    public function destroy(Categoria $categoria)
    {
        DB::beginTransaction();

        try {
            $categoria->activo = false;
            $categoria->save();

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Categoría desactivada correctamente',
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al desactivar categoría {$categoria->id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al desactivar la categoría. Intenta nuevamente.',
            ], 500);
        }
    }

    public function activar(Categoria $categoria)
    {
        DB::beginTransaction();

        try {
            $categoria->activo = true;
            $categoria->save();

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Categoría activada correctamente',
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al activar categoría {$categoria->id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al activar la categoría. Intenta nuevamente.',
            ], 500);
        }
    }
}