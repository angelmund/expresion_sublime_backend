<!DOCTYPE html>
<html lang="es">
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.5;">
    <div style="max-width: 560px; margin: 0 auto; padding: 24px; border: 1px solid #e5e7eb; border-radius: 12px;">
        <h2 style="margin-top: 0; color: #111827;">ExpresiónSublime</h2>
        <p>Hola <strong>{{ $venta->user?->name ?? 'Cliente' }}</strong>,</p>
        <p>El estatus de tu pedido <strong>{{ $venta->folio }}</strong> ha cambiado a:</p>

        <div style="display: inline-block; padding: 8px 16px; background: #fff7ed; color: #c2410c; border-radius: 8px; font-weight: bold; margin: 12px 0;">
            {{ $venta->estatusVenta?->nombre ?? 'Actualizado' }}
        </div>

        <p style="margin-top: 16px;"><strong>Total del pedido:</strong> ${{ number_format($venta->total, 2) }} MXN</p>
        <p style="font-size: 13px; color: #6b7280; margin-top: 24px;">
            Si tienes alguna duda sobre tu diseño o entrega, responde a este correo o escríbenos por WhatsApp.
            Gracias por confiar en ExpresiónSublime.
        </p>
    </div>
</body>
</html>