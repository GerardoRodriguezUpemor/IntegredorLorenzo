<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Cita;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::truncate();
        Course::truncate();
        Cita::truncate();
        Pago::truncate();
        AuditLog::truncate();

        echo "Base de datos limpia.\n";

        $admin = User::create([
            'name'     => 'Admin SkillReserve',
            'email'    => 'admin@skillreserve.co',
            'password' => 'admin123',
            'role'     => 'ADMIN',
        ]);

        $provider = User::create([
            'name'       => 'Juan Especialista',
            'email'      => 'juan@provider.co',
            'password'   => 'provider123',
            'role'       => 'PROVIDER',
            'phone'      => '555-0101',
            'specialty'  => 'Estilismo',
            'bio'        => 'Especialista',        
        ]);

        Course::create([
            'name'         => 'Curso Verificado',
            'description'  => 'Este curso ya está verificado y visible para los clientes.',      
            'category'     => 'Programación',
            'provider_id'  => (string) $provider->_id,
            'status'       => 'APPROVED',
            'price'        => 150.00,
            'groups'       => [
                [
                    'id'            => (string) Str::uuid(),
                    'name'          => 'Grupo A',
                    'status'        => 'ACTIVE',
                    'max_capacity'  => 10,
                    'current_count' => 0,
                    'schedule_options' => [
                        [
                            'id'            => 'opt_1',
                            'proposed_date' => now()->addDays(7)->format('Y-m-d\T10:00:00\Z'),
                            'vote_count'    => 0,
                            'votes'         => []
                        ]
                    ]
                ]
            ]
        ]);

        Course::create([
            'name'         => 'Curso Por Verificar',
            'description'  => 'Este curso está pendiente de aprobación por el administrador.',      
            'category'     => 'Gestión',
            'provider_id'  => (string) $provider->_id,
            'status'       => 'PENDING_APPROVAL',
            'price'        => 200.00,
            'groups'       => [
                [
                    'id'            => (string) Str::uuid(),
                    'name'          => 'Grupo B',
                    'status'        => 'ACTIVE',
                    'max_capacity'  => 5,
                    'current_count' => 0,
                    'schedule_options' => [
                        [
                            'id'            => 'opt_1',
                            'proposed_date' => now()->addDays(5)->format('Y-m-d\T18:00:00\Z'),
                            'vote_count'    => 0,
                            'votes'         => []
                        ]
                    ]
                ]
            ]
        ]);

        $client = User::create([
            'name'     => 'Gerardo Cliente',
            'email'    => 'gerardo@client.co',
            'password' => 'client123',
            'role'     => 'CLIENT',
            'phone'    => '555-0202',
        ]);

        echo "\nSkillReserve co - Datos inicializados.\n";
    }
}