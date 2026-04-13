<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Servicios - SkillReserve co</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; margin: 0; padding: 30px; color: #333; }
        .brand { color: #1a2b4b; font-size: 28px; font-weight: 800; letter-spacing: 1px; }
        .tagline { color: #f39c12; font-size: 11px; text-transform: uppercase; font-weight: bold; letter-spacing: 1px; margin-bottom: 10px; }
        .brand-logo { display: inline-block; width: 40px; height: 40px; background: #fff; border-radius: 50%; color: #2ecc71; font-size: 20px; font-weight: bold; text-align: center; line-height: 40px; border: 3px solid #f39c12; vertical-align: middle; margin-right: 10px; }
        h1 { font-size: 20px; border-bottom: 2px solid #1a2b4b; padding-bottom: 10px; margin-bottom: 20px; margin-top: 30px; color: #1a2b4b; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #1a2b4b; color: #fff; padding: 12px; text-align: left; font-size: 11px; text-transform: uppercase; }
        td { padding: 10px 12px; border-bottom: 1px solid #eee; font-size: 12px; }
        .status-badge { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 9px; font-weight: bold; color: #fff; }
        .status-approved { background: #2ecc71; }
        .status-pending { background: #f39c12; }
        .status-rejected { background: #e74c3c; }
    </style>
</head>
<body>
    <div class="brand"><div class="brand-logo">SR</div>SkillReserve</div>
    <div class="tagline">RESERVA TUS CURSOS Y APRENDE</div>
    
    <h1>Catálogo Maestros de Servicios</h1>

    <table>
        <thead>
            <tr>
                <th>Servicio</th>
                <th>Proveedor</th>
                <th>Estado</th>
                <th>Cant. Grupos</th>
                <th>Inscritos / Capacidad</th>
            </tr>
        </thead>
        <tbody>
            @foreach($courses as $course)
            @php
                $groups = collect($course->groups ?? []);
                $currentEnrollment = $groups->sum('current_count');
                $totalCapacity = $groups->sum('max_capacity');
            @endphp
            <tr>
                <td><strong>{{ $course->name }}</strong><br><small>{{ Str::limit($course->description, 50) }}</small></td>
                <td>{{ $userNames[$course->provider_id] ?? 'Sistema' }}</td>
                <td>
                    @if($course->status === 'APPROVED')
                        <span class="status-badge status-approved">APROBADO</span>
                    @elseif($course->status === 'PENDING_APPROVAL')
                        <span class="status-badge status-pending">PENDIENTE</span>
                    @else
                        <span class="status-badge">{{ $course->status }}</span>
                    @endif
                </td>
                <td>{{ $groups->count() }} grupos</td>
                <td>{{ $currentEnrollment }} / {{ $totalCapacity }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
