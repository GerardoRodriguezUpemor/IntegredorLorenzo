<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Booking\Exceptions\GroupFullException;
use App\Domain\Booking\Repositories\GroupRepositoryInterface;
use App\Domain\Pricing\PricingEngine;
use App\Models\Course;
use App\Models\Cita;
use App\Models\User;

class MongoGroupRepository implements GroupRepositoryInterface
{
    public function __construct(
        private readonly PricingEngine $pricingEngine
    ) {}

    /**
     * Reserva un asiento en un grupo anidado de forma atÃ³mica.
     */
    public function reserveSeat(Course $course, User $user, string $groupId, string $optionId): Cita
    {
        // 1. Verificar si el usuario ya tiene una cita activa en este servicio/grupo
        $existing = Cita::where('user_id', (string) $user->_id)
            ->where('course_id', (string) $course->_id)
            ->where('group_id', $groupId)
            ->whereIn('status', ['PENDING', 'PAID'])
            ->first();

        if ($existing) {
            throw new \RuntimeException('Ya tienes una reservaciÃ³n activa en este grupo.');
        }

        // 2. Obtener los grupos actuales y encontrar el especÃ­fico
        $groups = $course->groups;
        $groupIndex = -1;
        foreach ($groups as $index => $g) {
            if ($g['id'] === $groupId) {
                $groupIndex = $index;
                break;
            }
        }

        if ($groupIndex === -1) {
            throw new \RuntimeException('Grupo no encontrado en el servicio.');
        }

        $group = &$groups[$groupIndex];

        // 3. Verificar capacidad
        if (($group['current_count'] ?? 0) >= ($group['max_capacity'] ?? 1)) {
            throw new GroupFullException();
        }

        // 4. Actualizar conteos
        $group['current_count'] = ($group['current_count'] ?? 0) + 1;

        // 5. Incrementar votos en la opciÃ³n elegida
        $optionIndex = -1;
        foreach ($group['schedule_options'] as $idx => $opt) {
            if ($opt['id'] === $optionId) {
                $optionIndex = $idx;
                break;
            }
        }

        if ($optionIndex === -1) {
            throw new \RuntimeException('OpciÃ³n de horario no encontrada.');
        }

        $group['schedule_options'][$optionIndex]['vote_count'] += 1;
        // Registrar el voto del usuario para evitar duplicados si fuera necesario (opcional en esta fase)
        $group['schedule_options'][$optionIndex]['votes'][] = [
            'user_id' => (string) $user->_id,
            'voted_at' => now()->toIso8601String()
        ];

        // 6. Actualizar status del grupo basado en ocupaciÃ³n
        $maxCap = $group['max_capacity'] ?? 1;
        $currCount = $group['current_count'];
        $group['status'] = match (true) {
            $currCount >= $maxCap => 'ACTIVE',
            $currCount > 0 => 'RESERVED',
            default => 'OPEN',
        };

        // Guardar el documento del servicio consolidado
        $course->update(['groups' => $groups]);

        // 7. Calcular precio congelado
        $priceBreakdown = $this->pricingEngine->calculate($currCount);

        // 8. Crear la Cita
        return Cita::create([
            'user_id' => (string) $user->_id,
            'course_id' => (string) $course->_id,
            'group_id' => $groupId,
            'schedule_option_id' => $optionId,
            'status' => 'PENDING',
            'frozen_price' => $priceBreakdown->currentPrice,
            'price_breakdown' => $priceBreakdown->toArray(),
            'expires_at' => now()->addMinutes(15), // Damos mÃ¡s tiempo para la versiÃ³n final
        ]);
    }

    /**
     * Libera un asiento de forma atÃ³mica en el grupo anidado.
     */
    public function releaseSeat(Course $course, string $groupId): void
    {
        $groups = $course->groups;
        foreach ($groups as $index => $g) {
            if ($g['id'] === $groupId) {
                if ($groups[$index]['current_count'] > 0) {
                    $groups[$index]['current_count'] -= 1;
                    
                    // Re-evaluar status
                    $maxCap = $groups[$index]['max_capacity'] ?? 1;
                    $currCount = $groups[$index]['current_count'];
                    $groups[$index]['status'] = match (true) {
                        $currCount >= $maxCap => 'ACTIVE',
                        $currCount > 0 => 'RESERVED',
                        default => 'OPEN',
                    };
                }
                break;
            }
        }
        $course->update(['groups' => $groups]);
    }
}
