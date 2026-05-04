<?php

namespace App\Infrastructure\Pdf;

use App\Models\Cita;
use App\Models\Course;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;

class ReceiptPdfGenerator
{
    /**
     * Genera un PDF de recibo para una Cita (Arquitectura 4 colecciones).
     * Marca: SkillReserve co
     */
    public function generate(Cita $cita)
    {
        $course = Course::find($cita->course_id);
        $client = User::find($cita->user_id);

        $group = collect($course->groups ?? [])->firstWhere('id', $cita->group_id);
        $schedule = collect($group['schedule_options'] ?? [])->firstWhere('id', $cita->schedule_option_id);

        $data = [
            'cita'         => $cita,
            'client'       => $client,
            'course'       => $course,
            'group'        => $group,
            'schedule'     => $schedule,
            'generated_at' => now()->format('d/m/Y H:i:s'),
        ];

        return Pdf::loadView('pdf.receipt', $data)
            ->setPaper('letter')
            ->setOption('defaultFont', 'sans-serif');
    }
}
