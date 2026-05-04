<?php

namespace App\Domain\Scheduling;

use App\Models\Course;

/**
 * Motor de votaciÃ³n de fechas â€” lÃ³gica para la arquitectura de 4 colecciones (Anidados).
 */
class VotingEngine
{
    public const MIN_OPTIONS = 3;
    public const MAX_OPTIONS = 5;

    /**
     * Valida que el nÃºmero de opciones propuestas sea vÃ¡lido.
     */
    public function validateOptionCount(int $count): void
    {
        if ($count < self::MIN_OPTIONS || $count > self::MAX_OPTIONS) {
            throw new \InvalidArgumentException(
                "Debe proponer entre " . self::MIN_OPTIONS . " y " . self::MAX_OPTIONS . " fechas. Recibido: {$count}"
            );
        }
    }

    /**
     * Determina la fecha ganadora de un grupo (la mÃ¡s votada).
     * En esta arquitectura, buscamos dentro del array de grupos de un Servicio.
     *
     * @param string $groupId
     * @return array|null ['option' => array, 'votes' => int]
     */
    public function getWinningDate(string $groupId): ?array
    {
        // Encontrar el servicio que contiene este grupo
        $course = Course::where('groups.id', $groupId)->first();
        if (!$course) return null;

        $group = collect($course->groups)->firstWhere('id', $groupId);
        if (!$group || empty($group['schedule_options'])) return null;

        // Ordenar opciones por vount_count descendente
        $winner = collect($group['schedule_options'])->sortByDesc('vote_count')->first();

        if (!$winner || $winner['vote_count'] === 0) {
            return null;
        }

        return [
            'option' => $winner,
            'votes' => $winner['vote_count'],
        ];
    }

    /**
     * Obtiene todas las opciones con sus votos para un grupo.
     */
    public function getOptionsWithVotes(string $groupId): array
    {
        $course = Course::where('groups.id', $groupId)->first();
        if (!$course) return [];

        $group = collect($course->groups)->firstWhere('id', $groupId);
        if (!$group) return [];

        return collect($group['schedule_options'] ?? [])
            ->sortByDesc('vote_count')
            ->values()
            ->toArray();
    }
}
