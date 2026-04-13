<?php

namespace App\Models;

use MongoDB\Laravel\Auth\User as MongoUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;

use MongoDB\Laravel\Eloquent\SoftDeletes;

class User extends MongoUser
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $connection = 'mongodb';
    protected $collection = 'usuarios';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'specialty',
        'professional_bio',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Citas de este usuario (como cliente).
     */
    public function citas()
    {
        return $this->hasMany(Cita::class, 'user_id');
    }

    /**
     * Â¿Es admin?
     */
    public function isAdmin(): bool
    {
        return $this->role === 'ADMIN';
    }

    /**
     * Â¿Es proveedor?
     */
    public function isProvider(): bool
    {
        return $this->role === 'PROVIDER';
    }

    /**
     * Â¿Es cliente?
     */
    public function isClient(): bool
    {
        return $this->role === 'CLIENT';
    }
}
