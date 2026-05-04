<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Pago extends Model
{
    use HasFactory;

    protected $connection = 'mongodb';
    protected $collection = 'pagos';

    protected $fillable = [
        'cita_id',     // ID de la Cita
        'user_id',     // ID del Cliente (User)
        'amount',      // Monto pagado
        'status',      // COMPLETED, PENDING, REFUNDED
        'method',      // Simulando: STRIPE, PAYPAL, etc.
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'float',
        'paid_at' => 'datetime',
    ];

    /**
     * La cita a la que pertenece este pago.
     */
    public function cita()
    {
        return $this->belongsTo(Cita::class, 'cita_id');
    }

    /**
     * El cliente que realizÃ³ el pago.
     */
    public function client()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
