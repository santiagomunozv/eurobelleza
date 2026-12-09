<?php

namespace App\Console\Commands;

use App\Mail\MemoryPressureAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;

class CheckMemoryPressure extends Command
{
    protected $signature = 'system:check-memory-pressure
                            {--threshold=10 : Cantidad de eventos de presión de memoria en la ventana que dispara la alerta}
                            {--window=60 : Ventana de tiempo a revisar, en minutos}';

    protected $description = 'Alerta por correo si el servidor muestra señales de presión de memoria sostenida (journalctl)';

    public function handle(): int
    {
        $threshold = (int) $this->option('threshold');
        $window = (int) $this->option('window');

        // journalctl interpreta --since en la hora local del servidor (UTC), no en
        // config('app.timezone') (America/Bogota); si no se fuerza UTC acá, la
        // ventana queda corrida ~5 horas y el conteo sale inflado (bug real visto
        // en producción el 9 dic 2026: alertas repetidas con conteos altos "pegados").
        $since = now('UTC')->subMinutes($window)->format('Y-m-d H:i:s');

        $result = Process::run(['journalctl', '--utc', '--since', $since, '--no-pager']);

        if ($result->failed()) {
            $this->error('No se pudo leer el journal del sistema: ' . trim($result->errorOutput()));
            return self::FAILURE;
        }

        $count = substr_count($result->output(), 'memory pressure');

        $this->info("Eventos de presión de memoria en los últimos {$window} min: {$count} (umbral: {$threshold})");

        if ($count < $threshold) {
            return self::SUCCESS;
        }

        $alertEmail = config('monitoring.ops_alert_email');

        if (!$alertEmail) {
            $this->warn('No hay correo configurado en monitoring.ops_alert_email; no se envía alerta.');
            return self::SUCCESS;
        }

        Mail::to($alertEmail)->send(new MemoryPressureAlert($count, $threshold, $window));

        $this->warn("Alerta enviada a {$alertEmail}: {$count} eventos de presión de memoria en los últimos {$window} minutos.");

        return self::SUCCESS;
    }
}
