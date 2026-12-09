<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Alertas de salud del servidor
    |--------------------------------------------------------------------------
    |
    | Correo al que se avisan señales de problemas en el servidor mismo
    | (ej. presión de memoria sostenida). Ver system:check-memory-pressure.
    |
    */

    'ops_alert_email' => env('OPS_ALERT_EMAIL', 'santiagom2506@gmail.com'),

];
