<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\EstatusPedidoActualizado;
use App\Models\Articulo;
use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class VentasController extends Controller
{
    public function index(Request $request)
    {
        $query = Venta::with([
            'user:id,name,email',
            'estatusVenta',
            'detalles.articulo:id,nombre,imagen_muestra',
            'detalles.medida',
            'detalles.tipoPersonalizacion',
        ])->latest();

        if ($request->filled('estatus_venta_id')) {
            $query->where('estatus_venta_id', $request->integer('estatus_venta_id'));
        }

        $ventas = $query->get();

        return response()->json($ventas);
    }

    public function store(Request $request)
    {
        $request->validate(
            [
                'user_id'                            => 'nullable|exists:users,id',
                'estatus_venta_id'                   => 'nullable|exists:estatus_ventas,id',
                'detalles'                           => 'required|array|min:1',
                'detalles.*.articulo_id'             => 'required|exists:articulos,id',
                'detalles.*.medida_id'               => 'nullable|exists:medidas,id',
                'detalles.*.tipo_personalizacion_id' => 'nullable|exists:tipos_personalizacion,id',
                'detalles.*.cantidad'                => 'required|integer|min:1|max:5000',
                'detalles.*.notas_diseno'            => 'nullable|string|max:1000',
            ],
            [
                'detalles.required'                         => 'El pedido debe contener al menos un artículo.',
                'detalles.min'                              => 'El pedido debe contener al menos un artículo.',
                'detalles.*.articulo_id.required'           => 'Selecciona un artículo válido.',
                'detalles.*.articulo_id.exists'             => 'El artículo seleccionado no existe.',
                'detalles.*.medida_id.exists'               => 'La medida seleccionada no existe.',
                'detalles.*.tipo_personalizacion_id.exists' => 'El tipo de personalización no existe.',
                'detalles.*.cantidad.required'              => 'La cantidad es obligatoria.',
                'detalles.*.cantidad.min'                   => 'La cantidad debe ser al menos 1.',
                'detalles.*.cantidad.max'                   => 'La cantidad no debe exceder 5000. Si necesitas más unidades, por favor agrega en las notas el número de unidades.',
                'detalles.*.notas_diseno.max'               => 'Las notas de diseño no deben exceder los 1000 caracteres.',
            ]
        );

        DB::beginTransaction();

        try {
            $totalVenta = 0;
            $itemsParaGuardar = [];

            foreach ($request->detalles as $item) {
                $articulo = Articulo::findOrFail($item['articulo_id']);

                $precioBase = (!empty($articulo->precio_descuento) && $articulo->precio_descuento > 0)
                    ? (float) $articulo->precio_descuento
                    : (float) $articulo->precio_base;

                $precioAdicional = 0;
                if (!empty($item['medida_id'])) {
                    $pivote = DB::table('articulo_medida')
                        ->where('articulo_id', $item['articulo_id'])
                        ->where('medida_id', $item['medida_id'])
                        ->first();

                    if ($pivote) {
                        $precioAdicional = (float) ($pivote->precio_adicional ?? 0);
                    }
                }

                $precioUnitario = $precioBase + $precioAdicional;
                $totalVenta += $precioUnitario * (int) $item['cantidad'];

                $itemsParaGuardar[] = [
                    'articulo_id'             => $item['articulo_id'],
                    'medida_id'               => $item['medida_id'] ?? null,
                    'tipo_personalizacion_id' => $item['tipo_personalizacion_id'] ?? null,
                    'cantidad'                => $item['cantidad'],
                    'precio_unitario'         => $precioUnitario,
                    'notas_diseno'            => $item['notas_diseno'] ?? null,
                ];
            }

            $venta = Venta::create([
                'user_id'          => $request->user_id ?? Auth::id(),
                'estatus_venta_id' => $request->estatus_venta_id ?? 1,
                'folio'            => 'ES-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
                'total'            => $totalVenta,
            ]);

            $venta->detalles()->createMany($itemsParaGuardar);

            DB::commit();

            $venta->load([
                'user:id,name,email',
                'estatusVenta',
                'detalles.articulo:id,nombre,imagen_muestra',
                'detalles.medida',
                'detalles.tipoPersonalizacion',
            ]);

            return response()->json([
                'status'  => true,
                'message' => 'Pedido creado con éxito',
                'venta'   => $venta,
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al crear pedido: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al crear el pedido. Intenta nuevamente.',
            ], 500);
        }
    }

    public function show(Venta $venta)
    {
        $venta->load([
            'user:id,name,email',
            'estatusVenta',
            'detalles.articulo:id,nombre,imagen_muestra',
            'detalles.medida',
            'detalles.tipoPersonalizacion',
        ]);

        return response()->json([
            'status' => true,
            'venta'  => $venta,
        ], 200);
    }

    public function update(Request $request, Venta $venta)
    {
        $request->validate(
            [
                'estatus_venta_id' => 'required|exists:estatus_ventas,id',
            ],
            [
                'estatus_venta_id.required' => 'Selecciona un estatus válido.',
                'estatus_venta_id.exists'   => 'El estatus seleccionado no existe.',
            ]
        );

        DB::beginTransaction();

        try {
            $estatusAnterior = $venta->estatus_venta_id;

            $venta->update([
                'estatus_venta_id' => $request->estatus_venta_id,
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al actualizar pedido {$venta->folio}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al actualizar el pedido. Intenta nuevamente.',
            ], 500);
        }

        $venta->load([
            'user:id,name,email',
            'estatusVenta',
            'detalles.articulo:id,nombre,imagen_muestra',
            'detalles.medida',
            'detalles.tipoPersonalizacion',
        ]);

        if (
            $estatusAnterior != $venta->estatus_venta_id
            && !empty($venta->user?->email)
            && filter_var($venta->user->email, FILTER_VALIDATE_EMAIL)
        ) {
            try {
                Mail::to($venta->user->email)->send(new EstatusPedidoActualizado($venta));
            } catch (\Throwable $e) {
                Log::warning("Error al enviar correo del pedido {$venta->folio}: " . $e->getMessage());
            }
        }

        return response()->json([
            'status'  => true,
            'message' => 'Pedido actualizado correctamente',
            'venta'   => $venta,
        ], 200);
    }
}