<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\Temporadas;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class TemporadasController extends Controller
{
    public function index()
    {
        $esAdmin = Auth::check()
            && Auth::user()->activo
            && Auth::user()->hasAnyRole(['admin', 'user']);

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
    }

    public function store(Request $request)
    {
        if (!Auth::check() || !Auth::user()->activo || !Auth::user()->hasAnyRole(['admin', 'user'])) {
            return response()->json(['status' => false, 'message' => 'No autorizado'], 403);
        }

        $validated = $request->validate(
            [
                'nombre' => ['required', 'string', 'max:100', 'unique:temporadas,nombre'],
                'slug' => ['nullable', 'string', 'max:100', 'unique:temporadas,slug'],
                'orden' => ['nullable', 'integer'],
                'activo' => ['sometimes', 'boolean'],
            ],
            [
                'nombre.required' => 'El nombre de la temporada es obligatorio.',
                'nombre.string' => 'El nombre de la temporada debe ser una cadena de texto.',
                'nombre.max' => 'El nombre de la temporada no debe exceder los 100 caracteres.',
                'nombre.unique' => 'Ya existe una temporada con ese nombre.',
                'slug.string' => 'El slug de la temporada debe ser una cadena de texto.',
                'slug.max' => 'El slug de la temporada no debe exceder los 100 caracteres.',
                'slug.unique' => 'Ya existe una temporada con ese slug.',
                'orden.integer' => 'El campo orden debe ser un número entero.',
                'activo.boolean' => 'El campo activo debe ser verdadero o falso.',
            ]
        );

        $temporada = Temporadas::create([
            'nombre' => trim($validated['nombre']),
            'slug'   => $validated['slug'] ?? Str::slug($validated['nombre']),
            'orden'  => $validated['orden'] ?? null,
            'activo' => $validated['activo'] ?? true,
        ]);

        return response()->json([
            'message' => 'Temporada creada correctamente.',
            'data'    => $temporada,
        ], 201);
    }

    public function update(Request $request, Temporadas $temporada)
    {
        if (!Auth::check() || !Auth::user()->activo || !Auth::user()->hasAnyRole(['admin', 'user'])) {
            return response()->json(['status' => false, 'message' => 'No autorizado'], 403);
        }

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
                'orden' => ['nullable', 'integer'],
                'activo' => ['sometimes', 'boolean'],
            ],
            [
                'nombre.required' => 'El nombre de la temporada es obligatorio.',
                'nombre.string' => 'El nombre de la temporada debe ser una cadena de texto.',
                'nombre.max' => 'El nombre de la temporada no debe exceder los 100 caracteres.',
                'nombre.unique' => 'Ya existe una temporada con ese nombre.',
                'slug.string' => 'El slug de la temporada debe ser una cadena de texto.',
                'slug.max' => 'El slug de la temporada no debe exceder los 100 caracteres.',
                'slug.unique' => 'Ya existe una temporada con ese slug.',
                'orden.integer' => 'El campo orden debe ser un número entero.',
                'activo.boolean' => 'El campo activo debe ser verdadero o falso.',
            ]
        );

        $temporada->update([
            'nombre' => trim($validated['nombre']),
            'slug'   => $validated['slug'] ?? Str::slug($validated['nombre']),
            'orden'  => $validated['orden'] ?? $temporada->orden,
            'activo' => $validated['activo'] ?? $temporada->activo,
        ]);

        return response()->json([
            'message' => 'Temporada actualizada correctamente.',
            'data'    => $temporada,
        ]);
    }

    public function destroy(Temporadas $temporada)
    {
        if (!Auth::check() || !Auth::user()->activo || !Auth::user()->hasAnyRole(['admin', 'user'])) {
            return response()->json(['status' => false, 'message' => 'No autorizado'], 403);
        }

        $temporada->activo = false;
        $temporada->save();

        return response()->json(['status' => true, 'message' => 'Temporada desactivada correctamente'], 200);
    }

    public function activar(Temporadas $temporada)
    {
        if (!Auth::check() || !Auth::user()->activo || !Auth::user()->hasAnyRole(['admin', 'user'])) {
            return response()->json(['status' => false, 'message' => 'No autorizado'], 403);
        }

        $temporada->activo = true;
        $temporada->save();

        return response()->json(['status' => true, 'message' => 'Temporada activada correctamente'], 200);
    }
}
