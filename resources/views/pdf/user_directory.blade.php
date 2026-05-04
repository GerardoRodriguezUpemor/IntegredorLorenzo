<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Directorio Global - SkillReserve co</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; margin: 0; padding: 30px; color: #333; }
        .brand { color: #1a2b4b; font-size: 28px; font-weight: 800; letter-spacing: 1px; }
        .tagline { color: #f39c12; font-size: 11px; text-transform: uppercase; font-weight: bold; letter-spacing: 1px; margin-bottom: 10px; }
        .brand-logo { display: inline-block; width: 40px; height: 40px; background: #fff; border-radius: 50%; color: #2ecc71; font-size: 20px; font-weight: bold; text-align: center; line-height: 40px; border: 3px solid #f39c12; vertical-align: middle; margin-right: 10px; }
        h1 { font-size: 20px; border-bottom: 2px solid #1a2b4b; padding-bottom: 10px; margin-bottom: 20px; color: #1a2b4b; margin-top: 30px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #1a2b4b; color: #fff; padding: 12px; text-align: left; font-size: 11px; text-transform: uppercase; }
        td { padding: 10px 12px; border-bottom: 1px solid #eee; font-size: 12px; }
        .role-badge { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 10px; font-weight: bold; color: #fff; }
        .role-admin { background: #1a2b4b; }
        .role-provider { background: #f39c12; }
        .role-client { background: #2ecc71; }
        .footer { position: fixed; bottom: 20px; width: 100%; text-align: center; font-size: 10px; color: #999; }
    </style>
</head>
<body>
    <div class="brand"><div class="brand-logo">SR</div>SkillReserve</div>
    <div class="tagline">RESERVA TUS CURSOS Y APRENDE</div>
    
    <h1>Directorio General de Usuarios</h1>

    <table>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Correo Electrónico</th>
                <th>Rol</th>
                <th>Teléfono</th>
                <th>Especialidad / Perfil</th>
            </tr>
        </thead>
        <tbody>
            @foreach($users as $user)
            <tr>
                <td><strong>{{ $user->name }}</strong></td>
                <td>{{ $user->email }}</td>
                <td>
                    @if($user->role === 'ADMINISTRADOR')
                        <span class="role-badge role-admin">ADMIN</span>
                    @elseif($user->role === 'PROVEEDOR')
                        <span class="role-badge role-provider">PROVEEDOR</span>
                    @else
                        <span class="role-badge role-client">CLIENTE</span>
                    @endif
                </td>
                <td>{{ $user->phone ?? 'N/A' }}</td>
                <td>{{ $user->specialty ?? $user->role }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Generado el {{ $generated_at }} | SkillReserve co - Administración Interna
    </div>
</body>
</html>
