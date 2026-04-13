<?php

namespace App\Http\Controllers\Api\Client;

use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MyCoursesController extends Controller
{
    /**
     * GET /api/v1/my-courses
     * Mis servicios inscritos/pagados (Arquitectura 4 colecciones).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->attributes->get('authenticated_user');

        $citas = Cita::where('user_id', (string) $user->_id)
            ->whereIn('status', ['PENDING', 'PAID'])
            ->with(['service.provider'])
            ->orderBy('created_at', 'desc')
            ->get();

        $enrolledServices = $citas->map(function ($cita) {
            $course = $cita->service;
            $provider = $course?->provider;
            
            // Encontrar el grupo especÃ­fico dentro del array anidado
            $group = collect($course->groups ?? [])->firstWhere('id', $cita->group_id);

            return [
                'cita_id' => (string) $cita->_id,
                'status' => $cita->status,
                'frozen_price' => $cita->frozen_price,
                'paid_at' => $cita->paid_at ? $cita->paid_at->toIso8601String() : null,
                'expires_at' => $cita->status === 'PENDING' ? ($cita->expires_at ? $cita->expires_at->toIso8601String() : null) : null,
                'course' => [
                    'id' => $course ? (string) $course->_id : null,
                    'name' => $course->name ?? 'N/A',
                    'description' => $course->description ?? '',
                ],
                'teacher' => [
                    'name' => $provider->name ?? 'N/A',
                    'specialty' => $provider->specialty ?? 'N/A',
                ],
                'group' => [
                    'id' => $cita->group_id,
                    'name' => $group['name'] ?? 'N/A',
                    'current_count' => $group['current_count'] ?? 0,
                    'max_capacity' => $group['max_capacity'] ?? 1,
                ],
                'schedule_options' => collect($group['schedule_options'] ?? [])->map(fn($opt) => [
                    'id' => $opt['id'],
                    'proposed_date' => $opt['proposed_date'],
                    'vote_count' => $opt['vote_count'],
                ]),
            ];
        });

        return response()->json([
            'data' => $enrolledServices,
            'message' => 'Mis servicios inscritos (Datos de subdocumentos).',
            'status' => 'success',
        ]);
    }
}
