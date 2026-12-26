<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Disenos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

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
        if (!Auth::check() || !Auth::user()->activo || !Auth::user()->hasAnyRole(['admin', 'user'])) {
            return response()->json(['status' => false, 'message' => 'No autorizado'], 403);
        }
        $validated = $request->validate([
            'nombre'       => 'sometimes|required|string|max:150',
            'categoria_id' => 'sometimes|required|exists:categorias,id',
            'temporada_id' => 'nullable|exists:temporadas,id',
            'activo'       => 'sometimes|boolean',
            'imagen'       => 'nullable|image|mimes:png,jpg,jpeg,webp|max:8192',
        ], [
            'nombre.required'       => 'El nombre del diseño es obligatorio.',
            'nombre.max'            => 'El nombre no puede tener más de 150 caracteres.',
            'categoria_id.required' => 'Debes seleccionar una categoría.',
            'categoria_id.exists'   => 'La categoría seleccionada no existe.',
            'temporada_id.exists'   => 'La temporada seleccionada no existe.',
            'imagen.uploaded'       => 'No se pudo subir la imagen. Verifica que no supere el tamaño máximo permitido por el servidor (8 MB).',
            'imagen.image'          => 'El archivo seleccionado debe ser una imagen válida.',
            'imagen.mimes'          => 'La imagen debe estar en formato PNG, JPG, JPEG o WEBP.',
            'imagen.max'            => 'La imagen no debe pesar más de 8 MB.',
        ]);

        $carpeta = $this->resolverCarpeta(
            (int) $validated['categoria_id'],
            isset($validated['temporada_id']) ? (int) $validated['temporada_id'] : null
        );

        $archivo = $request->file('imagen');
        $nombreUnico = Str::ulid() . '.' . strtolower($archivo->getClientOriginalExtension());
        $ruta = $archivo->storeAs($carpeta, $nombreUnico, 'public');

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

    public function update(Request $request, Disenos $diseno)
    {
        if (!Auth::check() || !Auth::user()->activo || !Auth::user()->hasAnyRole(['admin', 'user'])) {
            return response()->json(['status' => false, 'message' => 'No autorizado'], 403);
        }

        $validated = $request->validate([
            'nombre'       => 'sometimes|required|string|max:150',
            'categoria_id' => 'sometimes|required|exists:categorias,id',
            'temporada_id' => 'nullable|exists:temporadas,id',
            'activo'       => 'sometimes|boolean',
            'imagen'       => 'nullable|image|mimes:png,jpg,jpeg,webp|max:8192',
        ], [
            'nombre.required'       => 'El nombre del diseño es obligatorio.',
            'nombre.max'            => 'El nombre no puede tener más de 150 caracteres.',
            'categoria_id.required' => 'Debes seleccionar una categoría.',
            'categoria_id.exists'   => 'La categoría seleccionada no existe.',
            'temporada_id.exists'   => 'La temporada seleccionada no existe.',
            'imagen.uploaded'       => 'No se pudo subir la imagen. Verifica que no supere el tamaño máximo permitido por el servidor (8 MB).',
            'imagen.image'          => 'El archivo seleccionado debe ser una imagen válida.',
            'imagen.mimes'          => 'La imagen debe estar en formato PNG, JPG, JPEG o WEBP.',
            'imagen.max'            => 'La imagen no debe pesar más de 8 MB.',
        ]);

        if ($request->hasFile('imagen')) {
            // Borra la imagen anterior del disco
            if ($diseno->imagen && Storage::disk('public')->exists($diseno->imagen)) {
                Storage::disk('public')->delete($diseno->imagen);
            }

            $categoriaId = (int) ($validated['categoria_id'] ?? $diseno->categoria_id);
            $temporadaId = array_key_exists('temporada_id', $validated)
                ? ($validated['temporada_id'] ? (int) $validated['temporada_id'] : null)
                : $diseno->temporada_id;

            $carpeta = $this->resolverCarpeta($categoriaId, $temporadaId);
            $archivo = $request->file('imagen');
            $nombreUnico = Str::ulid() . '.' . strtolower($archivo->getClientOriginalExtension());
            $validated['imagen'] = $archivo->storeAs($carpeta, $nombreUnico, 'public');
        }

        $diseno->update($validated);

        return response()->json([
            'status'  => 'ok',
            'message' => 'Diseño actualizado correctamente.',
            'diseno'  => $diseno->fresh(['categoria:id,nombre', 'temporada:id,nombre,slug']),
        ]);
    }
        
        // public function storeBulk(Request $request)
        // {
        //     $request->validate([
        //         'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
        //         'temporada_id' => ['nullable', 'integer', 'exists:temporadas,id'],
        //         'imagenes'     => ['required', 'array', 'min:1', 'max:30'],
        //         'imagenes.*'   => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:8192'],
        //         'nombres'      => ['nullable', 'array'],
        //         'nombres.*'    => ['nullable', 'string', 'max:150'],
        //     ]);

        //     $categoriaId = $request->integer('categoria_id');
        //     $temporadaId = $request->filled('temporada_id') ? $request->integer('temporada_id') : null;
        //     $carpetaDestino = $this->resolverCarpeta($categoriaId, $temporadaId);

        //     $creados = [];

        //     foreach ($request->file('imagenes') as $index => $archivo) {
        //         $extension = strtolower($archivo->getClientOriginalExtension());
        //         $nombreUnico = Str::ulid() . '.' . $extension;
        //         $ruta = $archivo->storeAs($carpetaDestino, $nombreUnico, 'public');

        //         $nombreBase = pathinfo($archivo->getClientOriginalName(), PATHINFO_FILENAME);
        //         $nombreLimpio = $request->input("nombres.{$index}")
        //             ?: Str::of($nombreBase)->replace(['-', '_'], ' ')->title()->toString();

        //         $creados[] = Disenos::create([
        //             'nombre'       => $nombreLimpio,
        //             'imagen'       => $ruta,
        //             'categoria_id' => $categoriaId,
        //             'temporada_id' => $temporadaId,
        //             'activo'       => true,
        //         ]);
        //     }

        //     return response()->json([
        //         'status'  => 'ok',
        //         'message' => count($creados) . ' diseño(s) subido(s) correctamente.',
        //         'data'    => $creados,
        //     ], 201);
        // }

    public function destroy(Disenos $diseno)
    {
        if (!Auth::check() || !Auth::user()->activo || !Auth::user()->hasAnyRole(['admin', 'user'])) {
            return response()->json(['status' => false, 'message' => 'No autorizado'], 403);
        }
        if ($diseno->imagen && Storage::disk('public')->exists($diseno->imagen)) {
            Storage::disk('public')->delete($diseno->imagen);
        }
        $diseno->delete();

        return response()->json([
            'status' => 'ok',
            'message' => 'Diseño eliminado.',
        ]);
    }

    private function resolverCarpeta(int $categoriaId, ?int $temporadaId): string
    {
        if (!Auth::check() || !Auth::user()->activo || !Auth::user()->hasAnyRole(['admin', 'user'])) {
            return response()->json(['status' => false, 'message' => 'No autorizado'], 403);
        }
        $categoriaNombre = DB::table('categorias')->where('id', $categoriaId)->value('nombre') ?? 'general';
        $categoriaSlug = Str::slug($categoriaNombre);

        $temporadaSlug = 'general';
        if ($temporadaId) {
            $temporadaSlug = DB::table('temporadas')->where('id', $temporadaId)->value('slug') ?? 'general';
        }

        return "disenos/{$categoriaSlug}/{$temporadaSlug}";
    }
}