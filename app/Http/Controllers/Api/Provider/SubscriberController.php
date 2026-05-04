<?php

namespace App\Http\Controllers\Api\Provider;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Cita;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriberController extends Controller
{
    /**
     * GET /api/v1/provider/courses/{courseId}/subscribers
     */
    public function index(Request $request, string $courseId): JsonResponse     
    {
        $user = $request->attributes->get("authenticated_user");
        
        $course = Course::where("_id", $courseId)
            ->where("provider_id", (string) $user->_id)
            ->first();

        if (!$course) {
            return response()->json(["message" => "Curso no encontrado.", "status" => "error"], 404);
        }

        $citas = Cita::where("course_id", (string) $course->_id)
            ->whereIn("status", ["PENDING", "PAID"])
            ->with(["client"])
            ->get();

        $subscribers = $citas->map(function ($cita) use ($course) {
            $group = collect($course->groups ?? [])->firstWhere("id", $cita->group_id);
            return [
                "student_id" => $cita->user_id,
                "student_name" => $cita->client->name ?? "N/A",
                "student_email" => $cita->client->email ?? "N/A",
                "group_name" => $group["name"] ?? "N/A",
                "group_id" => $cita->group_id,
                "status" => $cita->status,
                "frozen_price" => $cita->frozen_price,
                "reserved_at" => $cita->created_at,
            ];
        });

        return response()->json([
            "data" => [
                "course" => [
                    "id" => (string) $course->_id,
                    "name" => $course->name,
                ],
                "total_subscribers" => $subscribers->count(),
                "subscribers" => $subscribers,
                "groups_summary" => collect($course->groups ?? [])->map(fn($g) => [
                    "id" => $g["id"],
                    "name" => $g["name"],
                    "current_count" => $g["current_count"] ?? 0,
                    "max_capacity" => $g["max_capacity"] ?? 1,
                    "status" => $g["status"] ?? "ACTIVE",
                ]),
            ],
            "message" => "Suscriptores del curso.",
            "status" => "success",
        ]);
    }
}
