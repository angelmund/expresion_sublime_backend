<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Nuevo mensaje de contacto</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.5;">
  <h2 style="color: #ea580c;">Nuevo mensaje desde Expresión Sublime</h2>
  <p><strong>Nombre:</strong> {{ $datos['nombre'] }}</p>
  <p><strong>Correo:</strong> {{ $datos['email'] }}</p>
  <p><strong>Asunto:</strong> {{ $datos['asunto'] ?? 'Sin asunto' }}</p>
  <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 16px 0;" />
  <p style="white-space: pre-line;">{{ $datos['mensaje'] }}</p>
</body>
</html>