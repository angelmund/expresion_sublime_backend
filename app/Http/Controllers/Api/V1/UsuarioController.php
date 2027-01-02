<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    public function index()
    {
        try {
            $usuarios = User::with('roles')->get()->map(function ($user) {
                return [
                    'id'         => $user->id,
                    'name'       => $user->name,
                    'email'      => $user->email,
                    'is_admin'   => $user->hasAnyRole(['superadmin', 'admin']),
                    'roles'      => $user->getRoleNames(),
                    'activo'     => $user->activo ?? true,
                    'created_at' => $user->created_at,
                ];
            });

            return response()->json($usuarios);
        } catch (\Throwable $e) {
            Log::error('Error al listar usuarios: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al obtener los usuarios. Intenta nuevamente.',
            ], 500);
        }
    }

    public function toggleRole($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return response()->json([
                'status'  => false,
                'message' => 'No puedes cambiar tu propio rol por seguridad.',
            ], 403);
        }

        if ($user->hasRole('superadmin') && !Auth::user()->hasRole('superadmin')) {
            return response()->json([
                'status'  => false,
                'message' => 'No tienes permisos para modificar a un superadmin.',
            ], 403);
        }

        DB::beginTransaction();

        try {
            if ($user->hasRole('admin')) {
                $user->syncRoles(['user']);
                $isAdmin = false;
            } else {
                $user->syncRoles(['admin']);
                $isAdmin = true;
            }

            DB::commit();

            return response()->json([
                'status'   => true,
                'message'  => 'Rol actualizado correctamente',
                'is_admin' => $isAdmin,
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al cambiar rol del usuario {$id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al actualizar el rol. Intenta nuevamente.',
            ], 500);
        }
    }

    public function roles()
    {
        try {
            $query = Role::query()->select('id', 'name')->orderBy('name');

            if (!Auth::user()->hasRole('superadmin')) {
                $query->where('name', '!=', 'superadmin');
            }

            return response()->json($query->get());
        } catch (\Throwable $e) {
            Log::error('Error al listar roles: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al obtener los roles.',
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role'     => ['required', 'string', 'exists:roles,name'],
        ]);

        if ($request->role === 'superadmin' && !Auth::user()->hasRole('superadmin')) {
            return response()->json([
                'status'  => false,
                'message' => 'Solo un superadmin puede asignar el rol superadmin.',
            ], 403);
        }

        DB::beginTransaction();

        try {
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
                'activo'   => true,
            ]);

            $user->syncRoles([$request->role]);

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Usuario creado con éxito',
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al crear usuario: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al crear el usuario. Intenta nuevamente.',
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($user->hasRole('superadmin') && !Auth::user()->hasRole('superadmin')) {
            return response()->json([
                'status'  => false,
                'message' => 'No tienes permisos para modificar a un superadmin.',
            ], 403);
        }

        $request->validate([
            'name'     => 'sometimes|required|string|max:255',
            'email'    => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'role'     => ['sometimes', 'required', 'string', 'exists:roles,name'],
        ]);

        if ($request->filled('role') && $request->role === 'superadmin' && !Auth::user()->hasRole('superadmin')) {
            return response()->json([
                'status'  => false,
                'message' => 'Solo un superadmin puede asignar el rol superadmin.',
            ], 403);
        }

        DB::beginTransaction();

        try {
            $user->name = $request->name ?? $user->name;
            $user->email = $request->email ?? $user->email;

            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
            }

            if ($request->has('activo') && $user->id !== Auth::id()) {
                $user->activo = filter_var($request->activo, FILTER_VALIDATE_BOOLEAN);
            }

            $user->save();

            if ($request->filled('role') && $user->id !== Auth::id()) {
                $user->syncRoles([$request->role]);
            }

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Usuario actualizado correctamente',
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al actualizar usuario {$id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al actualizar el usuario. Intenta nuevamente.',
            ], 500);
        }
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return response()->json([
                'status'  => false,
                'message' => 'No puedes desactivar tu propio usuario',
            ], 403);
        }

        if ($user->hasRole('superadmin') && !Auth::user()->hasRole('superadmin')) {
            return response()->json([
                'status'  => false,
                'message' => 'No tienes permisos para desactivar a un superadmin.',
            ], 403);
        }

        DB::beginTransaction();

        try {
            $user->activo = false;
            $user->save();

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Usuario desactivado correctamente',
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al desactivar usuario {$id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al desactivar el usuario. Intenta nuevamente.',
            ], 500);
        }
    }

    public function activar($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return response()->json([
                'status'  => false,
                'message' => 'No puedes activar tu propio usuario',
            ], 403);
        }

        if ($user->hasRole('superadmin') && !Auth::user()->hasRole('superadmin')) {
            return response()->json([
                'status'  => false,
                'message' => 'No tienes permisos para activar a un superadmin.',
            ], 403);
        }

        DB::beginTransaction();

        try {
            $user->activo = true;
            $user->save();

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Usuario activado correctamente',
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error al activar usuario {$id}: " . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Ocurrió un error al activar el usuario. Intenta nuevamente.',
            ], 500);
        }
    }
}
