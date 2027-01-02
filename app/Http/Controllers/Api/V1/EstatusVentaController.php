<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\EstatusVenta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EstatusVentaController extends Controller
{
    public function index()
    {
        try {
            $estatus = EstatusVenta::select('id', 'nombre', 'color', 'activo')->get();

            return response()->json($estatus);
        } catch (\Throwable $e) {
            Log::error('Error al listar estatus de venta: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al obtener los estatus. Intenta nuevamente.',
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'color'  => 'required|string|max:50',
        ]);

        DB::beginTransaction();

        try {
            $data = $request->only(['nombre', 'color']);
            $data['activo'] = filter_var($request->activo, FILTER_VALIDATE_BOOLEAN);

            $estatus = EstatusVenta::create($data);

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Estatus creado con éxito',
                'estatus' => $estatus,
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al crear estatus de venta: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al crear el estatus. Intenta nuevamente.',
            ], 500);
        }
    }

    public function show(EstatusVenta $estatusVenta)
    {
        return response()->json([
            'status'  => true,
            'estatus' => $estatusVenta,
        ], 200);
    }

    public function update(Request $request, $id)
    {
        $estatusVenta = EstatusVenta::findOrFail($id);

        $request->validate([
            'nombre' => 'sometimes|required|string|max:255',
            'color'  => 'sometimes|required|string|max:50',
        ]);

        DB::beginTransaction();

        try {
            $data = $request->only(['nombre', 'color']);
            if ($request->has('activo')) {
                $data['activo'] = filter_var($request->activo, FILTER_VALIDATE_BOOLEAN);
            }

            $estatusVenta->update($data);

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Estatus actualizado correctamente',
                'estatus' => $estatusVenta,
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al actualizar estatus de venta {$id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al actualizar el estatus. Intenta nuevamente.',
            ], 500);
        }
    }

    public function destroy($id)
    {
        $estatusVenta = EstatusVenta::findOrFail($id);

        DB::beginTransaction();

        try {
            $estatusVenta->activo = false;
            $estatusVenta->save();

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Estatus desactivado correctamente',
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al desactivar estatus de venta {$id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al desactivar el estatus. Intenta nuevamente.',
            ], 500);
        }
    }

    public function activar($id)
    {
        $estatusVenta = EstatusVenta::findOrFail($id);

        DB::beginTransaction();

        try {
            $estatusVenta->activo = true;
            $estatusVenta->save();

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Estatus activado correctamente',
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al activar estatus de venta {$id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al activar el estatus. Intenta nuevamente.',
            ], 500);
        }
    }
}