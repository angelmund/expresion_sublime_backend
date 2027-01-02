<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\RedSocial;
use App\Models\Sucursal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SucursalController extends Controller
{
    // --- RUTA PÚBLICA ---
    public function contactoPublico()
    {
        try {
            $sucursal = Sucursal::with([
                'redesSociales' => fn ($q) => $q
                    ->where('redes_sociales.activo', true)
                    ->wherePivot('activo', true),
            ])
                ->where('activo', true)
                ->first();

            if (!$sucursal) {
                return response()->json(['data' => null]);
            }

            return response()->json([
                'data' => [
                    'id'            => $sucursal->id,
                    'nombre'        => $sucursal->nombre,
                    'slug'          => $sucursal->slug,
                    'email'         => $sucursal->email,
                    'telefono'      => $sucursal->telefono,
                    'whatsapp'      => $sucursal->whatsapp,
                    'direccion'     => $sucursal->direccion,
                    'ciudad'        => $sucursal->ciudad,
                    'estado'        => $sucursal->estado,
                    'codigo_postal' => $sucursal->codigo_postal,
                    'lat'           => $sucursal->lat,
                    'lng'           => $sucursal->lng,
                    'horario'       => $sucursal->horario,
                    'redes'         => $sucursal->redesSociales->map(fn ($r) => [
                        'id'     => $r->id,
                        'nombre' => $r->nombre,
                        'slug'   => $r->slug,
                        'icono'  => $r->icono,
                        'url'    => $r->pivot->url,
                        'handle' => $r->pivot->handle,
                    ])->values(),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al cargar contacto público de sucursal: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al obtener los datos de contacto.',
            ], 500);
        }
    }

    // --- RUTAS ADMIN ---
    public function redesCatalogo()
    {
        try {
            $redes = RedSocial::where('activo', true)
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'slug', 'icono', 'url_base']);

            return response()->json(['data' => $redes]);
        } catch (\Throwable $e) {
            Log::error('Error al cargar catálogo de redes sociales: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al obtener el catálogo de redes sociales.',
            ], 500);
        }
    }

    public function index()
    {
        try {
            $sucursales = Sucursal::with('redesSociales')
                ->orderBy('id')
                ->get();

            return response()->json(['data' => $sucursales]);
        } catch (\Throwable $e) {
            Log::error('Error al listar sucursales: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al obtener las sucursales.',
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate(
            [
                'nombre' => [
                    'required',
                    'string',
                    'min:3',
                    'max:120',
                ],
                'slug' => [
                    'nullable',
                    'string',
                    'max:140',
                    'alpha_dash',
                    Rule::unique('sucursales', 'slug'),
                ],
                'email' => [
                    'nullable',
                    'email:rfc',
                    'max:150',
                ],
                'telefono' => [
                    'nullable',
                    'string',
                    'max:20',
                    'regex:/^\+?[\d\s\-()]{10,20}$/',
                ],
                'whatsapp' => [
                    'nullable',
                    'string',
                    'max:16',
                    'regex:/^\+?\d{10,15}$/',
                ],
                'direccion' => [
                    'nullable',
                    'string',
                    'min:5',
                    'max:255',
                ],
                'ciudad' => [
                    'required',
                    'string',
                    'min:2',
                    'max:100',
                ],
                'estado' => [
                    'required',
                    'string',
                    'min:2',
                    'max:100',
                ],
                'codigo_postal' => [
                    'nullable',
                    'string',
                    'regex:/^\d{5}$/',
                ],
                'lat' => [
                    'nullable',
                    'numeric',
                    'between:-90,90',
                ],
                'lng' => [
                    'nullable',
                    'numeric',
                    'between:-180,180',
                ],
                'horario' => [
                    'nullable',
                    'string',
                    'max:150',
                ],
                'activo' => [
                    'sometimes',
                    'boolean',
                ],
                'redes' => [
                    'nullable',
                    'array',
                ],
                'redes.*.red_social_id' => [
                    'required',
                    'exists:redes_sociales,id',
                ],
                'redes.*.url' => [
                    'required',
                    'url',
                    'max:255',
                ],
                'redes.*.handle' => [
                    'nullable',
                    'string',
                    'max:100',
                    'regex:/^@?[\w.\-]+$/',
                ],
                'redes.*.activo' => [
                    'sometimes',
                    'boolean',
                ],
            ],
            [
                'nombre.required'               => 'El nombre de la sucursal es obligatorio.',
                'nombre.string'                 => 'El nombre de la sucursal debe ser una cadena de texto.',
                'nombre.min'                    => 'El nombre debe tener al menos 3 caracteres.',
                'nombre.max'                    => 'El nombre no debe exceder los 120 caracteres.',
                'slug.string'                   => 'El slug debe ser una cadena de texto.',
                'slug.max'                      => 'El slug no debe exceder los 140 caracteres.',
                'slug.alpha_dash'               => 'El slug solo puede contener letras, números, guiones y guiones bajos.',
                'slug.unique'                   => 'Ya existe una sucursal con ese slug.',
                'email.email'                   => 'Ingresa un correo electrónico válido.',
                'email.max'                     => 'El correo no debe exceder los 150 caracteres.',
                'telefono.regex'                => 'Ingresa un teléfono válido (10 a 15 dígitos).',
                'whatsapp.regex'                => 'WhatsApp debe contener solo números (10 a 15 dígitos, sin espacios ni guiones).',
                'direccion.min'                 => 'La dirección debe tener al menos 5 caracteres.',
                'direccion.max'                 => 'La dirección no debe exceder los 255 caracteres.',
                'ciudad.required'               => 'La ciudad es obligatoria.',
                'ciudad.min'                    => 'La ciudad debe tener al menos 2 caracteres.',
                'estado.required'               => 'El estado es obligatorio.',
                'estado.min'                    => 'El estado debe tener al menos 2 caracteres.',
                'codigo_postal.regex'           => 'El código postal debe tener exactamente 5 dígitos.',
                'lat.numeric'                   => 'La latitud debe ser un valor numérico.',
                'lat.between'                   => 'La latitud debe estar entre -90 y 90.',
                'lng.numeric'                   => 'La longitud debe ser un valor numérico.',
                'lng.between'                   => 'La longitud debe estar entre -180 y 180.',
                'horario.max'                   => 'El horario no debe exceder los 150 caracteres.',
                'activo.boolean'                => 'El campo activo debe ser verdadero o falso.',
                'redes.array'                   => 'Las redes sociales deben enviarse en formato de lista.',
                'redes.*.red_social_id.required' => 'Selecciona una red social válida.',
                'redes.*.red_social_id.exists'   => 'La red social seleccionada no existe.',
                'redes.*.url.required'          => 'La URL de la red social es obligatoria.',
                'redes.*.url.url'               => 'La URL de la red social debe iniciar con http:// o https://.',
                'redes.*.url.max'               => 'La URL no debe exceder los 255 caracteres.',
                'redes.*.handle.regex'          => 'El usuario solo puede contener letras, números, puntos, guiones y @.',
                'redes.*.activo.boolean'        => 'El estado de la red social debe ser verdadero o falso.',
            ]
        );

        DB::beginTransaction();

        try {
            $validated['slug'] = !empty($validated['slug'])
                ? Str::slug($validated['slug'])
                : Str::slug($validated['nombre']);

            $sucursal = Sucursal::create(collect($validated)->except('redes')->toArray());

            if (isset($validated['redes'])) {
                $this->sincronizarRedes($sucursal, $validated['redes']);
            }

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Sucursal creada correctamente.',
                'data'    => $sucursal->load('redesSociales'),
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al crear sucursal: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al crear la sucursal. Intenta nuevamente.',
            ], 500);
        }
    }

    public function update(Request $request, Sucursal $sucursal)
    {
        $validated = $request->validate(
            [
                'nombre' => [
                    'required',
                    'string',
                    'min:3',
                    'max:120',
                ],
                'slug' => [
                    'nullable',
                    'string',
                    'max:140',
                    'alpha_dash',
                    Rule::unique('sucursales', 'slug')->ignore($sucursal->id),
                ],
                'email' => [
                    'nullable',
                    'email:rfc',
                    'max:150',
                ],
                'telefono' => [
                    'nullable',
                    'string',
                    'max:20',
                    'regex:/^\+?[\d\s\-()]{10,20}$/',
                ],
                'whatsapp' => [
                    'nullable',
                    'string',
                    'max:16',
                    'regex:/^\+?\d{10,15}$/',
                ],
                'direccion' => [
                    'nullable',
                    'string',
                    'min:5',
                    'max:255',
                ],
                'ciudad' => [
                    'required',
                    'string',
                    'min:2',
                    'max:100',
                ],
                'estado' => [
                    'required',
                    'string',
                    'min:2',
                    'max:100',
                ],
                'codigo_postal' => [
                    'nullable',
                    'string',
                    'regex:/^\d{5}$/',
                ],
                'lat' => [
                    'nullable',
                    'numeric',
                    'between:-90,90',
                ],
                'lng' => [
                    'nullable',
                    'numeric',
                    'between:-180,180',
                ],
                'horario' => [
                    'nullable',
                    'string',
                    'max:150',
                ],
                'activo' => [
                    'sometimes',
                    'boolean',
                ],
                'redes' => [
                    'nullable',
                    'array',
                ],
                'redes.*.red_social_id' => [
                    'required',
                    'exists:redes_sociales,id',
                ],
                'redes.*.url' => [
                    'required',
                    'url',
                    'max:255',
                ],
                'redes.*.handle' => [
                    'nullable',
                    'string',
                    'max:100',
                    'regex:/^@?[\w.\-]+$/',
                ],
                'redes.*.activo' => [
                    'sometimes',
                    'boolean',
                ],
            ],
            [
                'nombre.required'               => 'El nombre de la sucursal es obligatorio.',
                'nombre.string'                 => 'El nombre de la sucursal debe ser una cadena de texto.',
                'nombre.min'                    => 'El nombre debe tener al menos 3 caracteres.',
                'nombre.max'                    => 'El nombre no debe exceder los 120 caracteres.',
                'slug.string'                   => 'El slug debe ser una cadena de texto.',
                'slug.max'                      => 'El slug no debe exceder los 140 caracteres.',
                'slug.alpha_dash'               => 'El slug solo puede contener letras, números, guiones y guiones bajos.',
                'slug.unique'                   => 'Ya existe una sucursal con ese slug.',
                'email.email'                   => 'Ingresa un correo electrónico válido.',
                'email.max'                     => 'El correo no debe exceder los 150 caracteres.',
                'telefono.regex'                => 'Ingresa un teléfono válido (10 a 15 dígitos).',
                'whatsapp.regex'                => 'WhatsApp debe contener solo números (10 a 15 dígitos, sin espacios ni guiones).',
                'direccion.min'                 => 'La dirección debe tener al menos 5 caracteres.',
                'direccion.max'                 => 'La dirección no debe exceder los 255 caracteres.',
                'ciudad.required'               => 'La ciudad es obligatoria.',
                'ciudad.min'                    => 'La ciudad debe tener al menos 2 caracteres.',
                'estado.required'               => 'El estado es obligatorio.',
                'estado.min'                    => 'El estado debe tener al menos 2 caracteres.',
                'codigo_postal.regex'           => 'El código postal debe tener exactamente 5 dígitos.',
                'lat.numeric'                   => 'La latitud debe ser un valor numérico.',
                'lat.between'                   => 'La latitud debe estar entre -90 y 90.',
                'lng.numeric'                   => 'La longitud debe ser un valor numérico.',
                'lng.between'                   => 'La longitud debe estar entre -180 y 180.',
                'horario.max'                   => 'El horario no debe exceder los 150 caracteres.',
                'activo.boolean'                => 'El campo activo debe ser verdadero o falso.',
                'redes.array'                   => 'Las redes sociales deben enviarse en formato de lista.',
                'redes.*.red_social_id.required' => 'Selecciona una red social válida.',
                'redes.*.red_social_id.exists'   => 'La red social seleccionada no existe.',
                'redes.*.url.required'          => 'La URL de la red social es obligatoria.',
                'redes.*.url.url'               => 'La URL de la red social debe iniciar con http:// o https://.',
                'redes.*.url.max'               => 'La URL no debe exceder los 255 caracteres.',
                'redes.*.handle.regex'          => 'El usuario solo puede contener letras, números, puntos, guiones y @.',
                'redes.*.activo.boolean'        => 'El estado de la red social debe ser verdadero o falso.',
            ]
        );

        DB::beginTransaction();

        try {
            if (isset($validated['nombre']) && empty($validated['slug'])) {
                $validated['slug'] = Str::slug($validated['nombre']);
            } elseif (!empty($validated['slug'])) {
                $validated['slug'] = Str::slug($validated['slug']);
            }

            $sucursal->update(collect($validated)->except('redes')->toArray());

            if ($request->has('redes')) {
                $this->sincronizarRedes($sucursal, $validated['redes'] ?? []);
            }

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Sucursal actualizada correctamente.',
                'data'    => $sucursal->fresh('redesSociales'),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al actualizar sucursal {$sucursal->id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al actualizar la sucursal. Intenta nuevamente.',
            ], 500);
        }
    }

    public function destroy(Sucursal $sucursal)
    {
        DB::beginTransaction();

        try {
            $sucursal->update(['activo' => false]);

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Sucursal desactivada.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al desactivar sucursal {$sucursal->id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al desactivar la sucursal. Intenta nuevamente.',
            ], 500);
        }
    }

    public function activar(Sucursal $sucursal)
    {
        DB::beginTransaction();

        try {
            $sucursal->update(['activo' => true]);

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Sucursal reactivada.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al reactivar sucursal {$sucursal->id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al reactivar la sucursal. Intenta nuevamente.',
            ], 500);
        }
    }

    private function sincronizarRedes(Sucursal $sucursal, array $redes): void
    {
        $syncData = [];
        foreach ($redes as $item) {
            if (empty($item['url'])) {
                continue;
            }
            $syncData[$item['red_social_id']] = [
                'url'    => $item['url'],
                'handle' => $item['handle'] ?? null,
                'activo' => $item['activo'] ?? true,
            ];
        }
        $sucursal->redesSociales()->sync($syncData);
    }
}