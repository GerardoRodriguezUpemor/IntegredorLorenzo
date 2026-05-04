<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseApprovalController extends Controller
{
    /**
     * GET /api/v1/admin/courses/pending
     */
    public function pending(Request $request): JsonResponse
    {
        $courses = Course::where('status', 'PENDING_APPROVAL')
            ->with('provider')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'data' => $courses,
            'message' => 'Servicios pendientes de aprobaciÃ³n (Arquitectura 4 colecciones).',
            'status' => 'success',
        ]);
    }

    /**
     * GET /api/v1/admin/courses
     */
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');

        $query = Course::with('provider');

        if ($status) {
            $query->where('status', strtoupper($status));
        }

        $courses = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'data' => $courses,
            'message' => 'Lista global de servicios.',
            'status' => 'success',
        ]);
    }

    /**
     * PATCH /api/v1/admin/courses/{courseId}/approve
     */
    public function approve(Request $request, string $courseId): JsonResponse
    {
        $course = Course::find($courseId);

        if (!$course) {
            return response()->json(['message' => 'Servicio no encontrado.', 'status' => 'error'], 404);
        }

        if ($course->status !== 'PENDING_APPROVAL') {
            return response()->json([
                'message' => "El servicio no estÃ¡ pendiente de aprobaciÃ³n (status actual: {$course->status}).",
                'status' => 'error',
            ], 409);
        }

        $admin = $request->attributes->get('authenticated_user');

        $course->update([
            'status' => 'APPROVED',
            'approved_by' => (string) $admin->_id,
            'approved_at' => now(),
        ]);

        AuditLog::record(
            (string) $admin->_id,
            'COURSE_APPROVED',
            'Course',
            $courseId,
            ['course_name' => $course->name]
        );

        return response()->json([
            'data' => $course->fresh()->load('provider'),
            'message' => 'Servicio aprobado exitosamente.',
            'status' => 'success',
        ]);
    }

    /**
     * PATCH /api/v1/admin/courses/{courseId}/reject
     */
    public function reject(Request $request, string $courseId): JsonResponse
    {
        $course = Course::find($courseId);

        if (!$course) {
            return response()->json(['message' => 'Servicio no encontrado.', 'status' => 'error'], 404);
        }

        if ($course->status !== 'PENDING_APPROVAL') {
            return response()->json([
                'message' => "El curso no estÃ¡ pendiente de aprobaciÃ³n.",
                'status' => 'error',
            ], 409);
        }

        $admin = $request->attributes->get('authenticated_user');

        $course->update([
            'status' => 'REJECTED',
            'rejection_reason' => $request->input('reason', 'Sin razÃ³n especificada.'),
        ]);

        AuditLog::record(
            (string) $admin->_id,
            'COURSE_REJECTED',
            'Course',
            $courseId,
            ['course_name' => $course->name, 'reason' => $course->rejection_reason]
        );

        return response()->json([
            'data' => $course->fresh(),
            'message' => 'Servicio rechazado.',
            'status' => 'success',
        ]);
    }

    /**
     * GET /api/v1/admin/courses/report
     */
    public function downloadReport(Request $request, \App\Infrastructure\Pdf\AdminCourseReportPdfGenerator $generator)
    {
        $courses = Course::orderBy('name', 'asc')->get();
        $pdfContent = $generator->generate($courses);

        return response($pdfContent)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="catalogo_servicios_ep4.pdf"');
    }
}
