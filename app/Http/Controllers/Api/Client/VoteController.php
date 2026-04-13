<?php

namespace App\Http\Controllers\Api\Client;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Cita;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class VoteController extends Controller
{
    /**
     * GET /api/v1/groups/{groupId}/schedule
     * Ver fechas disponibles y estado de los votos (con datos anidados).
     */
    public function schedule(Request $request, string $groupId): JsonResponse
    {
        $user = $request->attributes->get('authenticated_user');

        $course = Course::where('groups.id', $groupId)->first();

        if (!$course) {
            return response()->json(['message' => 'Grupo no encontrado.', 'status' => 'error'], 404);
        }

        $group = collect($course->groups)->firstWhere('id', $groupId);
        $options = collect($group['schedule_options'] ?? []);

        // Encontrar si el usuario ya votÃ³ en alguna de las opciones
        $myVoteId = null;
        foreach ($options as $opt) {
            $votes = collect($opt['votes'] ?? []);
            if ($votes->contains('user_id', (string) $user->_id)) {
                $myVoteId = $opt['id'];
                break;
            }
        }

        return response()->json([
            'data' => [
                'options' => $options->map(fn($opt) => [
                    'id' => $opt['id'],
                    'proposed_date' => $opt['proposed_date'],
                    'vote_count' => $opt['vote_count'],
                ]),
                'my_vote' => $myVoteId,
            ],
            'message' => 'Fechas propuestas para la clase (Datos anidados en Servicio).',
            'status' => 'success',
        ]);
    }

    /**
     * POST /api/v1/groups/{groupId}/vote
     * Votar por una fecha. Solo CLIENT con Pago confirmado pueden votar.
     */
    public function vote(Request $request, string $groupId): JsonResponse
    {
        $user = $request->attributes->get('authenticated_user');

        $validator = Validator::make($request->all(), [
            'schedule_option_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Debe especificar schedule_option_id.',
                'errors' => $validator->errors(),
                'status' => 'error',
            ], 422);
        }

        // Verificar que el cliente tiene Cita PAID en este grupo
        $hasPaid = Cita::where('user_id', (string) $user->_id)
            ->where('group_id', $groupId)
            ->where('status', 'PAID')
            ->exists();

        if (!$hasPaid) {
            return response()->json([
                'message' => 'Solo puedes votar si tienes un pago confirmado en este grupo.',
                'status' => 'error',
            ], 403);
        }

        // Obtener el curso y los grupos
        $course = Course::where('groups.id', $groupId)->first();
        if (!$course) {
            return response()->json(['message' => 'Servicio/Grupo no encontrado.', 'status' => 'error'], 404);
        }

        $groups = $course->groups;
        $groupIndex = -1;
        foreach ($groups as $idx => $g) {
            if ($g['id'] === $groupId) {
                $groupIndex = $idx;
                break;
            }
        }

        $group = &$groups[$groupIndex];
        $options = $group['schedule_options'] ?? [];
        $optionId = $request->schedule_option_id;

        // 1. Eliminar voto anterior si existe
        foreach ($options as $oIdx => $opt) {
            $votes = collect($opt['votes'] ?? []);
            if ($votes->contains('user_id', (string) $user->_id)) {
                // Quitar de este array
                $filteredVotes = $votes->reject(fn($v) => $v['user_id'] === (string) $user->_id)->values()->toArray();
                $options[$oIdx]['votes'] = $filteredVotes;
                $options[$oIdx]['vote_count'] = count($filteredVotes);
            }
        }

        // 2. Agregar el nuevo voto
        $foundOption = false;
        foreach ($options as $oIdx => $opt) {
            if ($opt['id'] === $optionId) {
                $options[$oIdx]['votes'][] = [
                    'user_id' => (string) $user->_id,
                    'voted_at' => now()->toIso8601String()
                ];
                $options[$oIdx]['vote_count'] = count($options[$oIdx]['votes']);
                $foundOption = true;
                break;
            }
        }

        if (!$foundOption) {
            return response()->json(['message' => 'La opciÃ³n de fecha no existe.', 'status' => 'error'], 404);
        }

        $group['schedule_options'] = $options;
        $course->update(['groups' => $groups]);

        return response()->json([
            'data' => [
                'voted_for' => $optionId,
            ],
            'message' => 'Â¡Voto registrado en el subdocumento del servicio!',
            'status' => 'success',
        ]);
    }
}
