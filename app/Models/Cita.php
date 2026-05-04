<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\SoftDeletes;

class Cita extends Model
{
    use HasFactory, SoftDeletes;

    protected $connection = 'mongodb';
    protected $collection = 'citas';

    protected $fillable = [
        'user_id',            // ID del Cliente (User)
        'course_id',          // ID del Servicio (Course)
        'group_id',           // ID del grupo dentro del array de Course
        'schedule_option_id', // ID del horario dentro del array de Group
        'status',             // PENDING, PAID, CANCELLED
        'frozen_price',
        'price_breakdown',
        'expires_at',
        'paid_at',
    ];

    protected $casts = [
        'frozen_price' => 'float',
        'price_breakdown' => 'array',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    /**
     * El cliente que realizÃ³ la cita.
     */
    public function client()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * El servicio asociado.
     */
    public function service()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * El pago asociado a esta cita.
     */
    public function payment()
    {
        return $this->hasOne(Pago::class, 'cita_id');
    }
}
