<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;

use App\Models\Disenos;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;

class DisenosController extends Controller
{
    public function index(Request $request)
    {
        $query = Disenos::with([
            'categoria:id,nombre',
            'temporada:id,nombre,slug',
        ])->where('activo', true);

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->integer('categoria_id'));
        }

        if ($request->filled('temporada_id')) {
            $query->where('temporada_id', $request->integer('temporada_id'));
        } elseif ($request->filled('temporada') && $request->temporada !== 'todas') {
            $tempParam = $request->temporada;
            $query->whereHas('temporada', function ($q) use ($tempParam) {
                $q->where('slug', $tempParam)->orWhere('id', $tempParam);
            });
        }

        $disenos = $query->orderByDesc('id')->get()->map(function ($d) {
            return [
                'id' => $d->id,
                'nombre' => $d->nombre,
                'imagen_url' => url('/api/v1/storage-media/' . ltrim($d->imagen, '/')),
                'categoria_id' => $d->categoria_id,
                'categoria_nombre' => $d->categoria?->nombre,
                'temporada_id' => $d->temporada_id,
                'temporada_nombre' => $d->temporada?->nombre,
                'temporada_slug' => $d->temporada?->slug,
                'temporada_descripcion' => $d->temporada?->descripcion,
                'temporada_orden' => $d->temporada?->orden,
            ];
        });

        return response()->json($disenos);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:150',
            'imagen' => 'required|image|mimes:png,jpg,jpeg,webp|max:5120',
            'categoria_id' => 'required|exists:categorias,id',
            'temporada_id' => 'nullable|exists:temporadas,id',
            'activo' => 'boolean',
        ]);

        $ruta = $request->file('imagen')->store('disenos', 'public');

        $diseno = Disenos::create([
            'nombre' => $validated['nombre'],
            'imagen' => $ruta,
            'categoria_id' => $validated['categoria_id'],
            'temporada_id' => $validated['temporada_id'] ?? null,
            'activo' => $validated['activo'] ?? true,
        ]);

        return response()->json([
            'status' => 'ok',
            'message' => 'Diseño guardado correctamente.',
            'diseno' => $diseno,
        ], 201);
    }

    public function destroy(Disenos $diseno)
    {
        if ($diseno->imagen && Storage::disk('public')->exists($diseno->imagen)) {
            Storage::disk('public')->delete($diseno->imagen);
        }
        $diseno->delete();

        return response()->json([
            'status' => 'ok',
            'message' => 'Diseño eliminado.',
        ]);
    }
}
