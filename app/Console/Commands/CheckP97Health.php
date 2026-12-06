<?php

namespace App\Console\Commands;

use App\Mail\P97HealthAlert;
use App\Models\SiesaP97File;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class CheckP97Health extends Command
{
    protected $signature = 'siesa:check-p97-health
                            {--expected=2 : Cantidad mínima de P97 esperados hoy a esta hora}
                            {--label= : Etiqueta descriptiva del chequeo para el correo (ej. "1:00 p.m.")}';

    protected $description = 'Alerta por correo si hoy no han llegado los P97 esperados (señal de que el bot RPA no está corriendo)';

    public function handle(): int
    {
        $expected = (int) $this->option('expected');
        $label = $this->option('label') ?: now()->format('g:i a');

        $today = now()->startOfDay();
        $received = SiesaP97File::query()
            ->where('generated_at', '>=', $today)
            ->count();

        $this->info("P97 recibidos hoy: {$received} (esperados: {$expected})");

        if ($received >= $expected) {
            return self::SUCCESS;
        }

        $alertEmail = config('siesa.p97_health_alert_email');

        if (!$alertEmail) {
            $this->warn('No hay correo configurado en siesa.p97_health_alert_email; no se envía alerta.');
            return self::SUCCESS;
        }

        Mail::to($alertEmail)->send(new P97HealthAlert($expected, $received, $label));

        $this->warn("Alerta enviada a {$alertEmail}: solo {$received} de {$expected} P97 esperados.");

        return self::SUCCESS;
    }
}
