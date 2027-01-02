<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Temporadas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TemporadasController extends Controller
{
    public function index()
    {
        try {
            // Esta ruta es pública y también la usa /admin, por eso se diferencia la respuesta según el rol
            $esAdmin = Auth::check()
                && Auth::user()->activo
                && Auth::user()->hasAnyRole(['superadmin', 'admin', 'user']);

            if ($esAdmin) {
                $temporadas = Temporadas::select('id', 'nombre', 'slug', 'orden', 'activo', 'created_at')
                    ->orderBy('nombre')
                    ->get();
            } else {
                $temporadas = Temporadas::select('id', 'nombre', 'slug', 'orden', 'activo', 'created_at')
                    ->where('activo', true)
                    ->orderBy('nombre')
                    ->get();
            }

            return response()->json([
                'data' => $temporadas,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al listar temporadas: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al obtener las temporadas. Intenta nuevamente.',
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate(
            [
                'nombre' => ['required', 'string', 'max:100', 'unique:temporadas,nombre'],
                'slug'   => ['nullable', 'string', 'max:100', 'unique:temporadas,slug'],
                'orden'  => ['nullable', 'integer'],
                'activo' => ['sometimes', 'boolean'],
            ],
            [
                'nombre.required' => 'El nombre de la temporada es obligatorio.',
                'nombre.string'   => 'El nombre de la temporada debe ser una cadena de texto.',
                'nombre.max'      => 'El nombre de la temporada no debe exceder los 100 caracteres.',
                'nombre.unique'   => 'Ya existe una temporada con ese nombre.',
                'slug.string'     => 'El slug de la temporada debe ser una cadena de texto.',
                'slug.max'        => 'El slug de la temporada no debe exceder los 100 caracteres.',
                'slug.unique'     => 'Ya existe una temporada con ese slug.',
                'orden.integer'   => 'El campo orden debe ser un número entero.',
                'activo.boolean'  => 'El campo activo debe ser verdadero o falso.',
            ]
        );

        DB::beginTransaction();

        try {
            $temporada = Temporadas::create([
                'nombre' => trim($validated['nombre']),
                'slug'   => $validated['slug'] ?? Str::slug($validated['nombre']),
                'orden'  => $validated['orden'] ?? null,
                'activo' => $validated['activo'] ?? true,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Temporada creada correctamente.',
                'data'    => $temporada,
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al crear temporada: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al crear la temporada. Intenta nuevamente.',
            ], 500);
        }
    }

    public function update(Request $request, Temporadas $temporada)
    {
        $validated = $request->validate(
            [
                'nombre' => [
                    'required',
                    'string',
                    'max:100',
                    Rule::unique('temporadas', 'nombre')->ignore($temporada->id),
                ],
                'slug' => [
                    'nullable',
                    'string',
                    'max:100',
                    Rule::unique('temporadas', 'slug')->ignore($temporada->id),
                ],
                'orden'  => ['nullable', 'integer'],
                'activo' => ['sometimes', 'boolean'],
            ],
            [
                'nombre.required' => 'El nombre de la temporada es obligatorio.',
                'nombre.string'   => 'El nombre de la temporada debe ser una cadena de texto.',
                'nombre.max'      => 'El nombre de la temporada no debe exceder los 100 caracteres.',
                'nombre.unique'   => 'Ya existe una temporada con ese nombre.',
                'slug.string'     => 'El slug de la temporada debe ser una cadena de texto.',
                'slug.max'        => 'El slug de la temporada no debe exceder los 100 caracteres.',
                'slug.unique'     => 'Ya existe una temporada con ese slug.',
                'orden.integer'   => 'El campo orden debe ser un número entero.',
                'activo.boolean'  => 'El campo activo debe ser verdadero o falso.',
            ]
        );

        DB::beginTransaction();

        try {
            $temporada->update([
                'nombre' => trim($validated['nombre']),
                'slug'   => $validated['slug'] ?? Str::slug($validated['nombre']),
                'orden'  => $validated['orden'] ?? $temporada->orden,
                'activo' => $validated['activo'] ?? $temporada->activo,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Temporada actualizada correctamente.',
                'data'    => $temporada,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al actualizar temporada {$temporada->id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al actualizar la temporada. Intenta nuevamente.',
            ], 500);
        }
    }

    public function destroy(Temporadas $temporada)
    {
        DB::beginTransaction();

        try {
            $temporada->activo = false;
            $temporada->save();

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Temporada desactivada correctamente',
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al desactivar temporada {$temporada->id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al desactivar la temporada. Intenta nuevamente.',
            ], 500);
        }
    }

    public function activar(Temporadas $temporada)
    {
        DB::beginTransaction();

        try {
            $temporada->activo = true;
            $temporada->save();

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Temporada activada correctamente',
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al activar temporada {$temporada->id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al activar la temporada. Intenta nuevamente.',
            ], 500);
        }
    }
}