<?php

namespace App\Http\Controllers\Api\Client;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    /**
     * GET /api/v1/services
     * Ver catÃ¡logo de servicios (pÃºblico).
     */
    public function index(Request $request): JsonResponse
    {
        $courses = Course::approved()
            ->with(['provider'])
            ->orderBy('approved_at', 'desc')
            ->get()
            ->map(function ($course) {
                // Procesar grupos anidados
                $groups = collect($course->groups ?? [])->map(function($g) {
                    $options = collect($g['schedule_options'] ?? []);
                    $nextDate = null;
                    
                    if ($options->isNotEmpty()) {
                        $maxVotes = $options->max('vote_count');
                        if ($maxVotes > 0) {
                            $nextItem = $options->firstWhere('vote_count', $maxVotes);
                            $nextDate = \Carbon\Carbon::parse($nextItem['proposed_date'] ?? null);
                        } else {
                            $nextDate = $options->where('proposed_date', '>=', now()->toIso8601String())
                                ->sortBy('proposed_date')
                                ->first()['proposed_date'] ?? null;
                            if ($nextDate) $nextDate = \Carbon\Carbon::parse($nextDate);
                        }
                    }

                    $maxCapacity = $g['max_capacity'] ?? 1;
                    $currentCount = $g['current_count'] ?? 0;

                    return [
                        'id' => $g['id'],
                        'name' => $g['name'],
                        'status' => $g['status'],
                        'available_seats' => max(0, $maxCapacity - $currentCount),
                        'current_count' => $currentCount,
                        'max_capacity' => $maxCapacity,
                        'next_date' => ($nextDate instanceof \Carbon\Carbon) ? $nextDate->toIso8601String() : $nextDate,
                    ];
                });

                return [
                    'id' => (string) $course->_id,
                    'name' => $course->name,
                    'description' => $course->description,
                    'teacher' => [
                        'name' => $course->provider->name ?? 'N/A',
                        'specialty' => $course->provider->specialty ?? 'N/A',
                    ],
                    'groups' => $groups,
                    'total_available_seats' => $groups->sum('available_seats'),
                ];
            });

        return response()->json([
            'data' => $courses,
            'message' => 'CatÃ¡logo de servicios disponibles (datos anidados).',
            'status' => 'success',
        ]);
    }

    /**
     * GET /api/v1/courses/{courseId}
     */
    public function show(Request $request, string $courseId): JsonResponse
    {
        $course = Course::approved()
            ->with(['provider'])
            ->find($courseId);

        if (!$course) {
            return response()->json(['message' => 'Servicio no encontrado.', 'status' => 'error'], 404);
        }

        return response()->json([
            'data' => [
                'id' => (string) $course->_id,
                'name' => $course->name,
                'description' => $course->description,
                'teacher' => [
                    'name' => $course->provider->name ?? 'N/A',
                    'specialty' => $course->provider->specialty ?? 'N/A',
                ],
                'groups' => collect($course->groups ?? [])->map(fn($g) => [
                    'id' => $g['id'],
                    'name' => $g['name'],
                    'status' => $g['status'],
                    'available_seats' => max(0, ($g['max_capacity'] ?? 1) - ($g['current_count'] ?? 0)),
                    'current_count' => $g['current_count'] ?? 0,
                    'max_capacity' => $g['max_capacity'] ?? 1,
                ]),
            ],
            'message' => 'Detalle del servicio.',
            'status' => 'success',
        ]);
    }
}
