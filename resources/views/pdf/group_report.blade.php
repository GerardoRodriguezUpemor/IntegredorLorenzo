<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Lista de Asistencia - SkillReserve co</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; margin: 0; padding: 40px; color: #333; }
        .brand { color: #1a2b4b; font-size: 28px; font-weight: 800; letter-spacing: 1px; }
        .tagline { color: #f39c12; font-size: 11px; text-transform: uppercase; font-weight: bold; letter-spacing: 1px; }
        .brand-logo { display: inline-block; width: 40px; height: 40px; background: #fff; border-radius: 50%; color: #2ecc71; font-size: 20px; font-weight: bold; text-align: center; line-height: 40px; border: 3px solid #f39c12; vertical-align: middle; margin-right: 10px; }
        .header-box { border-top: 5px solid #2ecc71; border-bottom: 2px solid #1a2b4b; border-left: 2px solid #1a2b4b; border-right: 2px solid #1a2b4b; border-radius: 8px; padding: 20px; margin: 20px 0; background: #f8f9fa; }
        .header-box h1 { margin: 0; font-size: 18px; color: #1a2b4b; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }     
        th { background: #f8f9fa; border-bottom: 2px solid #1a2b4b; padding: 10px; text-align: left; font-size: 11px; color: #1a2b4b; text-transform: uppercase; }
        td { padding: 12px 10px; border-bottom: 1px dotted #ccc; font-size: 13px; }
        .no-data { text-align: center; padding: 40px; border: 1px dashed #ccc; color: #999; }
    </style>
</head>
<body>
    <div style="width: 100%; display: table;">
        <div style="display: table-cell; vertical-align: middle;">
            <div class="brand"><div class="brand-logo">SR</div>SkillReserve</div>
            <div class="tagline">RESERVA TUS CURSOS Y APRENDE</div>

    <div class="header-box">
        <h1>{{ $course->name ?? 'Servicio' }}</h1>
        <p><strong>Grupo:</strong> {{ $group['name'] ?? 'General' }}</p>
        <p><strong>Horario:</strong> {{ $schedule['day'] ?? '' }} ({{ $schedule['start_time'] ?? '' }} - {{ $schedule['end_time'] ?? '' }})</p>
    </div>

    <h3>Alumnos Inscritos</h3>
    
    @if(count($clients) > 0)
    <table>
        <thead>
            <tr>
                <th width="10%">#</th>
                <th width="60%">Nombre del Alumno</th>
                <th width="30%">Firma de Asistencia</th>
            </tr>
        </thead>
        <tbody>
            @foreach($clients as $index => $client)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td><strong>{{ $client->name }}</strong><br><small>{{ $client->email }}</small></td>
                <td>_______________________</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <div class="no-data">
        Aún no hay alumnos inscritos en este horario.
    </div>
    @endif

    <div style="margin-top: 50px; font-size: 10px; text-align: right; color: #999;">
        Documento generado digitalmente por SkillReserve co<br>
        Fecha: {{ $generated_at }}
    </div>
</body>
</html>
