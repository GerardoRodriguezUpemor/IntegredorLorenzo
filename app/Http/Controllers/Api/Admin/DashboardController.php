<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Cita;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * GET /api/v1/admin/dashboard
     * EstadÃ­sticas basadas estrictamente en las 4 colecciones.
     */
    public function index(Request $request): JsonResponse
    {
        // 1. Usuarios (usuarios)
        $totalUsers = User::count();
        $totalClients = User::where('role', 'CLIENTE')->count();
        $totalProviders = User::where('role', 'PROVEEDOR')->count();

        // 2. Servicios (servicios)
        $totalServices = Course::count();
        $approvedServices = Course::where('status', 'APPROVED')->count();
        $pendingServices = Course::where('status', 'PENDING_APPROVAL')->count();

        // 3. Grupos (DATOS ANIDADOS en la colecciÃ³n servicios)
        $courses = Course::all();
        $totalGroups = 0;
        $activeGroups = 0;
        $fullGroups = 0;

        foreach ($courses as $course) {
            $groups = $course->groups ?? [];
            $totalGroups += count($groups);
            foreach ($groups as $group) {
                $status = $group['status'] ?? 'OPEN';
                if (in_array($status, ['RESERVED', 'ACTIVE'])) {
                    $activeGroups++;
                }
                if ($status === 'FULL') {
                    $fullGroups++;
                }
            }
        }

        // 4. Citas (citas)
        $totalCitas = Cita::count();
        $paidCitas = Cita::where('status', 'PAID')->count();
        $pendingCitas = Cita::where('status', 'PENDING')->count();

        // 5. Pagos (pagos) - ColecciÃ³n financiera para evaluaciÃ³n
        $totalRevenue = Pago::where('status', 'COMPLETED')->sum('amount');
        
        $monthlyRevenue = Pago::where('status', 'COMPLETED')
            ->where('paid_at', '>=', now()->startOfMonth())
            ->sum('amount');

        // Tasa de conversiÃ³n (Citas que terminan en Pago)
        $conversionRate = $totalCitas > 0
            ? round(($paidCitas / $totalCitas) * 100, 2)
            : 0;

        return response()->json([
            'data' => [
                'users' => [
                    'total' => $totalUsers,
                    'clients' => $totalClients,
                    'providers' => $totalProviders,
                ],
                'services' => [
                    'total' => $totalServices,
                    'approved' => $approvedServices,
                    'pending' => $pendingServices,
                ],
                'groups' => [
                    'total' => $totalGroups,
                    'counts' => [
                        'active' => $activeGroups,
                        'full' => $fullGroups,
                    ]
                ],
                'citas' => [
                    'total' => $totalCitas,
                    'paid' => $paidCitas,
                    'pending' => $pendingCitas,
                    'conversion_rate' => $conversionRate,
                ],
                'revenue' => [
                    'total' => round($totalRevenue, 2),
                    'this_month' => round($monthlyRevenue, 2),
                ],
            ],
            'message' => 'EstadÃ­sticas del Dashboard actualizadas (Arquitectura de 4 colecciones).',
            'status' => 'success',
        ]);
    }

    /**
     * GET /api/v1/admin/audit-log
     */
    public function auditLog(Request $request): JsonResponse
    {
        $logs = AuditLog::with('admin')
            ->orderBy('created_at', 'desc')
            ->take(50)
            ->get();

        return response()->json([
            'data' => $logs->map(fn($log) => [
                'id' => (string) $log->_id,
                'admin_name' => $log->admin->name ?? 'Sistema',
                'action' => $log->action,
                'entity_type' => $log->entity_type,
                'entity_id' => $log->entity_id,
                'metadata' => $log->metadata,
                'created_at' => $log->created_at->diffForHumans(),
            ]),
            'message' => 'Historial de acciones administrativas.',
            'status' => 'success',
        ]);
    }
}
