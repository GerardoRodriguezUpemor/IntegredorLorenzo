<?php

namespace App\Http\Controllers\Api\Client;

use App\Domain\Booking\Exceptions\GroupFullException;
use App\Domain\Booking\Repositories\GroupRepositoryInterface;
use App\Domain\Pricing\PricingEngine;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Cita;
use App\Models\Pago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BookingController extends Controller
{
    public function __construct(
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly PricingEngine $pricingEngine,
    ) {}

    /**
     * GET /api/v1/groups/{groupId}/pricing
     * Calcular precio actual del grupo (Datos anidados).
     */
    public function pricing(Request $request, string $groupId): JsonResponse
    {
        // Encontrar el servicio que contiene este grupo
        $course = Course::where('groups.id', $groupId)->first();

        if (!$course) {
            return response()->json(['message' => 'Grupo no encontrado.', 'status' => 'error'], 404);
        }

        $group = collect($course->groups)->firstWhere('id', $groupId);

        if (($group['current_count'] ?? 0) >= ($group['max_capacity'] ?? 1)) {
            return response()->json([
                'data' => [
                    'group' => ['id' => $groupId, 'name' => $group['name'], 'status' => 'FULL'],
                    'pricing' => null,
                ],
                'message' => 'Este grupo estÃ¡ lleno.',
                'status' => 'success',
            ]);
        }

        $nextPosition = ($group['current_count'] ?? 0) + 1;
        $priceBreakdown = $this->pricingEngine->calculate($nextPosition);

        return response()->json([
            'data' => [
                'group' => [
                    'id' => $groupId,
                    'name' => $group['name'],
                    'course' => $course->name,
                    'teacher' => $course->provider->name ?? 'N/A',
                    'current_count' => $group['current_count'] ?? 0,
                    'max_capacity' => $group['max_capacity'] ?? 1,
                    'available_seats' => max(0, ($group['max_capacity'] ?? 1) - ($group['current_count'] ?? 0)),
                    'your_position' => $nextPosition,
                ],
                'pricing' => $priceBreakdown->toArray(),
            ],
            'message' => "Precio calculado para el cliente #{$nextPosition} (Estructura de 4 colecciones).",
            'status' => 'success',
        ]);
    }

    /**
     * POST /api/v1/groups/{groupId}/reserve
     * Reservar asiento en el esquema anidado.
     */
    public function reserve(Request $request, string $groupId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'schedule_option_id' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Errores de validaciÃ³n.',
                'errors' => $validator->errors(),
                'status' => 'error',
            ], 422);
        }

        $course = Course::where('groups.id', $groupId)->first();

        if (!$course) {
            return response()->json(['message' => 'Servicio/Grupo no encontrado.', 'status' => 'error'], 404);
        }

        $user = $request->attributes->get('authenticated_user');

        try {
            $cita = $this->groupRepository->reserveSeat($course, $user, $groupId, $request->schedule_option_id);

            return response()->json([
                'data' => [
                    'reservation_id' => (string) $cita->_id,
                    'group_id' => $groupId,
                    'status' => $cita->status,
                    'frozen_price' => $cita->frozen_price,
                    'pricing' => $cita->price_breakdown,
                    'expires_at' => $cita->expires_at->toIso8601String(),
                ],
                'message' => 'Cita reservada exitosamente. Procede al pago.',
                'status' => 'success',
            ], 201);
        } catch (GroupFullException $e) {
            return response()->json(['message' => $e->getMessage(), 'status' => 'error'], 409);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage(), 'status' => 'error'], 409);
        }
    }

    /**
     * PATCH /api/v1/reservations/{reservationId}/confirm
     * Confirmar pago y crear registro en ColecciÃ³n 'pagos'.
     */
    public function confirm(Request $request, string $reservationId): JsonResponse
    {
        $user = $request->attributes->get('authenticated_user');

        $cita = Cita::where('_id', $reservationId)
            ->where('user_id', (string) $user->_id)
            ->first();

        if (!$cita) {
            return response()->json(['message' => 'Cita no encontrada.', 'status' => 'error'], 404);
        }

        if ($cita->status !== 'PENDING') {
            return response()->json([
                'message' => "La cita ya no estÃ¡ pendiente (status: {$cita->status}).",
                'status' => 'error',
            ], 409);
        }

        // 1. Actualizar Cita a PAID
        $cita->update([
            'status' => 'PAID',
            'paid_at' => now(),
        ]);

        // 2. Crear registro en la colecciÃ³n de PAGOS (Obligatorio)
        $pago = Pago::create([
            'cita_id' => (string) $cita->_id,
            'user_id' => (string) $user->_id,
            'amount' => $cita->frozen_price,
            'status' => 'COMPLETED',
            'method' => 'SIMULATED_STRIPE',
            'paid_at' => now(),
        ]);

        return response()->json([
            'data' => [
                'cita_id' => (string) $cita->_id,
                'pago_id' => (string) $pago->_id,
                'status' => 'PAID',
                'amount' => $pago->amount,
                'paid_at' => $pago->paid_at->toIso8601String(),
            ],
            'message' => 'Â¡Pago procesado y Cita confirmada! Registro creado en coleccion pagos.',
            'status' => 'success',
        ]);
    }
}
