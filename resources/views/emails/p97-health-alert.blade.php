<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
</head>
<body style="font-family: sans-serif; color: #1f2937;">
    <h2>⚠️ El bot de Siesa podría no estar corriendo</h2>

    <p>
        Chequeo de las <strong>{{ $checkLabel }}</strong>: se esperaban al menos
        <strong>{{ $expected }}</strong> reportes P97 hoy y solo se han recibido
        <strong>{{ $received }}</strong>.
    </p>

    <p>
        Esto suele significar que el bot (eurobelleza_rpa) no corrió en alguna de sus
        ventanas programadas de hoy, o que corrió pero falló antes de llegar a generar
        el P97. Revisa el PC de facturación (sesión bloqueada, equipo apagado o en
        suspensión) y los logs del bot.
    </p>

    <p style="color: #6b7280; font-size: 13px;">
        Correo automático generado por el integrador Eurobelleza.
    </p>
</body>
</html>
