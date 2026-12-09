<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
</head>
<body style="font-family: sans-serif; color: #1f2937;">
    <h2>⚠️ Presión de memoria alta en el servidor</h2>

    <p>
        En los últimos <strong>{{ $windowMinutes }} minutos</strong> el servidor reportó
        <strong>{{ $count }}</strong> eventos de presión de memoria (umbral: {{ $threshold }}).
    </p>

    <p>
        Esto suele ser señal de una fuga de memoria acumulándose con el tiempo de actividad
        del servidor, y puede terminar dejándolo sin responder (como pasó el 6 y el 9 de
        diciembre de 2026). Revisa <code>journalctl</code> y la memoria libre
        (<code>free -h</code>) en el servidor; si sigue subiendo, puede valer la pena
        reiniciar el servicio sospechoso (ej. el worker de colas) antes de que escale.
    </p>

    <p style="color: #6b7280; font-size: 13px;">
        Correo automático generado por el integrador Eurobelleza.
    </p>
</body>
</html>
