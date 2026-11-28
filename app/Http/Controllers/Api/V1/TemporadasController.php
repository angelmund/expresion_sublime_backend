<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\Temporadas;
use Illuminate\Support\Str;

class TemporadasController extends Controller
{
    public function index()
    {
        $temporadas = Temporadas::where('activo', true)
            ->orderBy('id')
            ->get(['id', 'nombre', 'slug', 'activo']);

        return response()->json($temporadas);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:100',
            'slug' => 'nullable|string|max:120|unique:temporadas,slug',
            'activo' => 'boolean',
        ]);

        $temporada = Temporadas::create([
            'nombre' => $validated['nombre'],
            'slug' => $validated['slug'] ?? Str::slug($validated['nombre']),
            'activo' => $validated['activo'] ?? true,
        ]);

        return response()->json([
            'status' => 'ok',
            'message' => 'Temporada creada correctamente.',
            'temporada' => $temporada,
        ], 201);
    }

    public function update(Request $request, Temporadas $temporada)
    {
        $validated = $request->validate([
            'nombre' => 'sometimes|required|string|max:100',
            'slug' => 'sometimes|nullable|string|max:120|unique:temporadas,slug,' . $temporada->id,
            'activo' => 'sometimes|boolean',
        ]);

        if (isset($validated['nombre']) && empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['nombre']);
        }

        $temporada->update($validated);

        return response()->json([
            'status' => 'ok',
            'message' => 'Temporada actualizada.',
            'temporada' => $temporada,
        ]);
    }
}
