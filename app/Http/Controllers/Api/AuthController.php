<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    /**
     * POST /api/v1/auth/register
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'password' => 'required|string|min:6',
            'role' => 'in:CLIENT,PROVIDER',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Errores de validaciÃ³n.',
                'errors' => $validator->errors(),
                'status' => 'error',
            ], 422);
        }

        // Verificar email Ãºnico en la colecciÃ³n 'usuarios'
        if (User::where('email', $request->email)->exists()) {
            return response()->json([
                'message' => 'El email ya estÃ¡ registrado.',
                'status' => 'error',
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'role' => $request->role ?? 'CLIENT',
            'specialty' => $request->specialty ?? ($request->role === 'PROVIDER' ? 'General' : null),
        ]);

        return response()->json([
            'data' => [
                'user' => [
                    'id' => (string) $user->_id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'specialty' => $user->specialty,
                ],
            ],
            'message' => 'Usuario registrado exitosamente en la plataforma.',
            'status' => 'success',
        ], 201);
    }

    /**
     * POST /api/v1/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Errores de validaciÃ³n.',
                'errors' => $validator->errors(),
                'status' => 'error',
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Credenciales incorrectas.',
                'status' => 'error',
            ], 401);
        }

        return response()->json([
            'data' => [
                'user' => [
                    'id' => (string) $user->_id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'specialty' => $user->specialty,
                ],
            ],
            'message' => 'Login exitoso.',
            'status' => 'success',
        ]);
    }
}
