<?php

namespace App\Http\Controllers\Api\Provider;

use App\Domain\Scheduling\VotingEngine;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ScheduleController extends Controller
{
    public function __construct(
        private readonly VotingEngine $votingEngine
    ) {}

    /**
     * POST /api/v1/provider/groups/{groupId}/schedule
     * Proponer 3-5 fechas para un grupo (anidado en servicios).
     */
    public function store(Request $request, string $groupId): JsonResponse
    {
        $user = $request->attributes->get('authenticated_user');
        
        // Encontrar el servicio que contiene el grupo y validar propiedad
        $course = Course::where('groups.id', $groupId)
            ->where('provider_id', (string) $user->_id)
            ->first();

        if (!$course) {
            return response()->json(['message' => 'Grupo no encontrado o no te pertenece.', 'status' => 'error'], 404);
        }

        $validator = Validator::make($request->all(), [
            'dates' => 'required|array|min:3|max:5',
            'dates.*' => 'required|date|after:now',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Debe proponer entre 3 y 5 fechas futuras.',
                'errors' => $validator->errors(),
                'status' => 'error',
            ], 422);
        }

        // Preparar nuevas opciones
        $options = [];
        foreach ($request->dates as $date) {
            $options[] = [
                'id' => (string) new \MongoDB\BSON\ObjectId(),
                'proposed_date' => $date,
                'vote_count' => 0,
                'votes' => [], // Usuarios que han votado
            ];
        }

        // Actualizar el array de grupos dentro del servicio
        $groups = $course->groups;
        foreach ($groups as $index => $group) {
            if ($group['id'] === $groupId) {
                $groups[$index]['schedule_options'] = $options;
                break;
            }
        }

        $course->update(['groups' => $groups]);

        return response()->json([
            'data' => $options,
            'message' => count($options) . ' fechas propuestas exitosamente en el grupo anidado.',
            'status' => 'success',
        ], 201);
    }

    /**
     * GET /api/v1/provider/groups/{groupId}/votes
     */
    public function votes(Request $request, string $groupId): JsonResponse
    {
        $user = $request->attributes->get('authenticated_user');
        
        $course = Course::where('groups.id', $groupId)
            ->where('provider_id', (string) $user->_id)
            ->first();

        if (!$course) {
            return response()->json(['message' => 'Grupo no encontrado o no te pertenece.', 'status' => 'error'], 404);
        }

        $options = $this->votingEngine->getOptionsWithVotes($groupId);

        // Encontrar info del grupo para el total de clientes
        $group = collect($course->groups)->firstWhere('id', $groupId);

        return response()->json([
            'data' => [
                'group_id' => $groupId,
                'total_students' => $group['current_count'] ?? 0,
                'options' => $options,
            ],
            'message' => 'Resultados de votaciÃ³n (datos anidados).',
            'status' => 'success',
        ]);
    }

    /**
     * GET /api/v1/provider/groups/{groupId}/winning-date
     */
    public function winningDate(Request $request, string $groupId): JsonResponse
    {
        $user = $request->attributes->get('authenticated_user');
        
        $course = Course::where('groups.id', $groupId)
            ->where('provider_id', (string) $user->_id)
            ->first();

        if (!$course) {
            return response()->json(['message' => 'Grupo no encontrado o no te pertenece.', 'status' => 'error'], 404);
        }

        $winner = $this->votingEngine->getWinningDate($groupId);

        if (!$winner) {
            return response()->json([
                'data' => null,
                'message' => 'AÃºn no hay votos registrados.',
                'status' => 'success',
            ]);
        }
        
        $group = collect($course->groups)->firstWhere('id', $groupId);

        return response()->json([
            'data' => [
                'winning_date' => $winner['option']['proposed_date'],
                'total_votes' => $winner['votes'],
                'total_students' => $group['current_count'] ?? 0,
            ],
            'message' => 'Fecha ganadora de la votaciÃ³n.',
            'status' => 'success',
        ]);
    }
}
