<?php

namespace App\Http\Controllers\Api\Provider;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CourseManagementController extends Controller
{
    /**
     * GET /api/v1/provider/courses
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->attributes->get('authenticated_user');
        
        // El usuario ya es el proveedor en esta nueva arquitectura (usuarios consolidada)
        if ($user->role !== 'PROVIDER') {
            return response()->json(['message' => 'Acceso denegado.', 'status' => 'error'], 403);
        }

        $courses = Course::where('provider_id', (string) $user->_id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'data' => $courses,
            'message' => 'Mis servicios (incluye grupos anidados).',
            'status' => 'success',
        ]);
    }

    /**
     * POST /api/v1/provider/courses
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'groups_count' => 'integer|min:1|max:10',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Errores de validaciÃ³n.',
                'errors' => $validator->errors(),
                'status' => 'error',
            ], 422);
        }

        $user = $request->attributes->get('authenticated_user');

        // Crear grupos como objetos anidados en un array
        $groups = [];
        $groupsCount = $request->input('groups_count', 2);
        for ($i = 1; $i <= $groupsCount; $i++) {
            $groups[] = [
                'id' => (string) new \MongoDB\BSON\ObjectId(),
                'name' => "Grupo {$i}",
                'status' => 'OPEN',
                'max_capacity' => 1, // Solo 1 persona por curso / grupo
                'current_count' => 0,
                'schedule_options' => [], // Horarios anidados dentro del grupo
            ];
        }

        $course = Course::create([
            'name' => $request->name,
            'description' => $request->description,
            'provider_id' => (string) $user->_id,
            'status' => 'DRAFT',
            'groups' => $groups,
        ]);

        return response()->json([
            'data' => $course,
            'message' => 'Servicio creado con grupos anidados. Usa /submit para enviarlo a revisiÃ³n.',
            'status' => 'success',
        ], 201);
    }

    /**
     * PUT /api/v1/provider/courses/{courseId}
     */
    public function update(Request $request, string $courseId): JsonResponse
    {
        $user = $request->attributes->get('authenticated_user');
        $course = Course::where('_id', $courseId)
            ->where('provider_id', (string) $user->_id)
            ->first();

        if (!$course) {
            return response()->json(['message' => 'Servicio no encontrado.', 'status' => 'error'], 404);
        }

        if (!in_array($course->status, ['DRAFT', 'REJECTED'])) {
            return response()->json([
                'message' => 'Solo puedes editar servicios en borrador o rechazados.',
                'status' => 'error',
            ], 409);
        }

        $course->update($request->only(['name', 'description']));

        return response()->json([
            'data' => $course->fresh(),
            'message' => 'InformaciÃ³n del servicio actualizada.',
            'status' => 'success',
        ]);
    }

    /**
     * PATCH /api/v1/provider/courses/{courseId}/submit
     */
    public function submit(Request $request, string $courseId): JsonResponse
    {
        $user = $request->attributes->get('authenticated_user');
        $course = Course::where('_id', $courseId)
            ->where('provider_id', (string) $user->_id)
            ->first();

        if (!$course) {
            return response()->json(['message' => 'Servicio no encontrado.', 'status' => 'error'], 404);
        }

        if (!in_array($course->status, ['DRAFT', 'REJECTED'])) {
            return response()->json([
                'message' => 'Solo puedes enviar a revisiÃ³n servicios en borrador o rechazados.',
                'status' => 'error',
            ], 409);
        }

        $course->update([
            'status' => 'PENDING_APPROVAL',
            'rejection_reason' => null,
        ]);

        return response()->json([
            'data' => $course->fresh(),
            'message' => 'Servicio enviado a revisiÃ³n con sus grupos internos.',
            'status' => 'success',
        ]);
    }

    /**
     * DELETE /api/v1/provider/courses/{courseId}
     */
    public function destroy(Request $request, string $courseId): JsonResponse
    {
        $user = $request->attributes->get('authenticated_user');
        $course = Course::where('_id', $courseId)
            ->where('provider_id', (string) $user->_id)
            ->first();

        if (!$course) {
            return response()->json(['message' => 'Servicio no encontrado.', 'status' => 'error'], 404);
        }

        if (!in_array($course->status, ['DRAFT', 'REJECTED'])) {
            return response()->json([
                'message' => 'No puedes eliminar un registro que ya estÃ¡ publicado o en revisiÃ³n.',
                'status' => 'error'
            ], 403);
        }

        $course->delete(); // Soft Delete

        return response()->json([
            'message' => 'Registro de servicio eliminado.',
            'status' => 'success',
        ]);
    }
}
