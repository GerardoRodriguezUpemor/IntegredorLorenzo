<?php

namespace App\Infrastructure\Pdf;

use App\Models\Cita;
use App\Models\Course;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;

class GroupReportPdfGenerator
{
    /**
     * Genera la lista de asistencia para un grupo específico.
     * Basado en la arquitectura de 4 colecciones.
     */
    public function generate(string $courseId, string $groupId, ?string $scheduleId = null)
    {
        $course = Course::find($courseId);
        
        // Extraer info del grupo y horario desde el array anidado
        $group = collect($course->groups ?? [])->firstWhere('id', $groupId);    
        
        if (!$scheduleId) {
            // Buscar la opción con más citas pagadas si no se especificó un horario (el ganador)
            $citas = Cita::where('course_id', $courseId)
                ->where('group_id', $groupId)
                ->where('status', 'PAID')
                ->get();
            
            // Asumir que el horario ganador es el que tiene más votos o citas.
            // Para simplicidad, tomamos el del primer alumno o el más repetido
            $scheduleId = $citas->countBy('schedule_option_id')->sortDesc()->keys()->first();
        } else {
            $citas = Cita::where('course_id', $courseId)
                ->where('group_id', $groupId)
                ->where('schedule_option_id', $scheduleId)
                ->where('status', 'PAID')
                ->get();
        }

        $schedule = collect($group['schedule_options'] ?? [])->firstWhere('id', $scheduleId);


        // Obtener los perfiles de los usuarios reales
        $clientIds = $citas->pluck('client_id');
        $clients = User::whereIn('_id', $clientIds)->get();

        $data = [
            'course'       => $course,
            'group'        => $group,
            'schedule'     => $schedule,
            'clients'      => $clients,
            'generated_at' => now()->format('d/m/Y H:i:s'),
        ];

        return Pdf::loadView('pdf.group_report', $data)
            ->setPaper('letter')
            ->setOption('defaultFont', 'sans-serif');
    }
}
