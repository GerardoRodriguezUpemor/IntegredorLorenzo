<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibo de Pago - SkillReserve co</title>
    <style>
        @page { margin: 0; }
        body { font-family: 'Helvetica', sans-serif; margin: 0; padding: 0; color: #333; }
        .header { background: #1a2b4b; color: #fff; padding: 40px; text-align: center; border-bottom: 10px solid #2ecc71; }
        .brand-container { text-align: center; padding: 20px; }
        .brand-logo { display: inline-block; width: 60px; height: 60px; background: #fff; border-radius: 50%; color: #2ecc71; font-size: 32px; font-weight: bold; line-height: 60px; border: 4px solid #f39c12; }
        .header h1 { margin: 15px 0 0; font-size: 32px; letter-spacing: 1px; font-weight: 800; color: #fff; }
        .header p { margin: 5px 0 0; color: #f39c12; font-size: 14px; text-transform: uppercase; font-weight: bold; }
        .content { padding: 40px; }
        .receipt-info { display: flex; justify-content: space-between; margin-bottom: 30px; border-bottom: 2px solid #eee; padding-bottom: 15px; }
        .info-block h3 { color: #1a2b4b; margin-bottom: 5px; font-size: 14px; text-transform: uppercase; }
        .info-block p { margin: 0; font-size: 16px; font-weight: bold; }
        .details-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .details-table th { background: #f8f9fa; text-align: left; padding: 12px; border-bottom: 2px solid #1a2b4b; font-size: 12px; color: #1a2b4b; }
        .details-table td { padding: 15px 12px; border-bottom: 1px solid #eee; font-size: 14px; }
        .total-section { text-align: right; margin-top: 20px; }
        .total-box { display: inline-block; background: #2ecc71; color: #fff; padding: 15px 30px; border-radius: 8px; text-align: right; }
        .total-box span { display: block; font-size: 12px; text-transform: uppercase; }
        .total-box strong { font-size: 24px; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; padding: 20px; font-size: 10px; color: #999; border-top: 1px solid #eee; }
        .stamp { border: 3px solid #2ecc71; color: #2ecc71; display: inline-block; padding: 10px; border-radius: 10px; transform: rotate(-10deg); font-weight: bold; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand-logo">SR</div>
        <h1>SkillReserve</h1>
        <p>RESERVA TUS CURSOS Y APRENDE</p>
    </div>

    <div class="content">
        <div style="width: 100%; display: table;">
            <div style="display: table-cell; width: 50%;">
                <div class="info-block">
                    <h3>Cliente</h3>
                    <p>{{ $client->name ?? 'Usuario' }}</p>
                    <small>{{ $client->email ?? '' }}</small>
                </div>
            </div>
            <div style="display: table-cell; width: 50%; text-align: right;">
                <div class="info-block">
                    <h3>Folio Cita</h3>
                    <p>#{{ substr((string) $cita->_id, -8) }}</p>
                    <small>Generado: {{ $generated_at }}</small>
                </div>
            </div>
        </div>

        <table class="details-table">
            <thead>
                <tr>
                    <th>Descripción del Servicio</th>
                    <th>Grupo / Horario</th>
                    <th>Monto</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>{{ $course->name ?? 'Servicio' }}</strong><br>
                        <small style="color: #666;">Folio: {{ $course->_id }}</small>
                    </td>
                    <td>
                        {{ $group['name'] ?? 'General' }}<br>
                        <small>{{ isset($schedule['proposed_date']) ? \Carbon\Carbon::parse($schedule['proposed_date'])->format('d M Y, h:i A') : 'Horario a Definir' }}</small>
                    </td>
                    <td>${{ number_format($cita->frozen_price ?? 0, 2) }}</td>   
                </tr>
            </tbody>
        </table>

        <div class="total-section">
            <div class="total-box">
                <span>Total Pagado</span>
                <strong>${{ number_format($cita->frozen_price ?? 0, 2) }} MXN</strong>
            </div>
        </div>

        <div style="text-align: left;">
            <div class="stamp">PAGO CONFIRMADO</div>
        </div>
    </div>

    <div class="footer">
        SkillReserve co - Plataforma Educativa Pro - Comprobante Digital No Fiscal
    </div>
</body>
</html>
