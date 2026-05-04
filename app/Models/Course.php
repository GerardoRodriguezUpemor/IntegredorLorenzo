<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasFactory, SoftDeletes;

    protected $connection = 'mongodb';
    protected $collection = 'servicios';

    protected $fillable = [
        'name',
        'description',
        'provider_id', // ID del Usuario con rol PROVIDER
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'groups', // Array anidado de grupos
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    protected $attributes = [
        'groups' => [],
    ];

    /**
     * El proveedor que creÃƒÂ³ este servicio.
     */
    public function provider()
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    /**
     * El admin que aprobÃƒÂ³ el servicio.
     */
    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Scope: solo servicios aprobados (visibles en catÃƒÂ¡logo).
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'APPROVED');
    }

    /**
     * Scope: servicios pendientes de aprobaciÃƒÂ³n.
     */
    public function scopePendingApproval($query)
    {
        return $query->where('status', 'PENDING_APPROVAL');
    }
}
