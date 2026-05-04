<?php

namespace App\Http\Controllers\Api\Provider;

use App\Http\Controllers\Controller;
use App\Infrastructure\Pdf\GroupReportPdfGenerator;
use App\Models\Course;
use Illuminate\Http\Request;

class GroupReportController extends Controller
{
    public function __construct(
        private readonly GroupReportPdfGenerator $pdfGenerator,
    ) {}

    /**
     * GET /api/v1/provider/groups/{groupId}/report
     */
    public function download(Request $request, string $groupId)
    {
        $user = $request->attributes->get("authenticated_user");

        // Find the course that contains this group and belongs to the provider
        $course = Course::where("groups.id", $groupId)
            ->where("provider_id", (string) $user->_id)
            ->first();

        if (!$course) {
            return response()->json(["message" => "Grupo no encontrado o no pertenece a usted.", "status" => "error"], 404);
        }

        // Find the specific group within the embedded array
        $group = collect($course->groups ?? [])->firstWhere("id", $groupId);

        if (!$group) {
            return response()->json(["message" => "Grupo no encontrado en el curso.", "status" => "error"], 404);
        }

        $maxCapacity = $group["max_capacity"] ?? 1;

        if (($group["current_count"] ?? 0) < $maxCapacity) {
            return response()->json(["message" => "El reporte solo esta disponible cuando el grupo esta lleno.", "status" => "error"], 409);
        }

        // We pass the course id and group to the generator
        $pdf = $this->pdfGenerator->generate((string) $course->_id, $groupId);

        $filename = "reporte_grupo_" . str_replace(" ", "_", strtolower($group["name"])) . ".pdf";

        return $pdf->download($filename);
    }
}
