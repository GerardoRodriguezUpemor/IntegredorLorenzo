<?php

namespace App\Domain\Booking\Repositories;

use App\Models\Course;
use App\Models\User;
use App\Models\Cita;

interface GroupRepositoryInterface
{
    /**
     * Reserva un asiento en un grupo anidado de forma atÃ³mica.
     *
     * @throws \App\Domain\Booking\Exceptions\GroupFullException
     */
    public function reserveSeat(Course $course, User $user, string $groupId, string $optionId): Cita;

    /**
     * Libera un asiento de forma atÃ³mica en el grupo anidado.
     */
    public function releaseSeat(Course $course, string $groupId): void;
}
