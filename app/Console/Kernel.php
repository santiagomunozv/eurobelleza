<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Recupera pedidos que no llegaron por webhook antes de cada ventana del RPA
        $schedule->command('shopify:sync-missing-orders')
            ->cron('15 6,12,18 * * *')
            ->timezone('America/Bogota');

        // Actualiza datos frescos de Shopify sin despachar reprocesos antes de cada ventana del RPA
        $schedule->command('orders:refresh-shopify-data --non-completed --days=5')
            ->cron('25 6,12,18 * * *')
            ->timezone('America/Bogota');

        // Reconsulta pedidos pending sin location_id en fulfillments, sin límite de días:
        // --non-completed --days=5 deja de revisarlos pasados 5 días, por lo que un pedido
        // al que Shopify le asigna bodega después de ese plazo quedaría pending para siempre
        // si no se revisa por separado sin ventana de tiempo.
        $schedule->command('orders:refresh-shopify-data --pending-without-fulfillments')
            ->cron('28 6,12,18 * * *')
            ->timezone('America/Bogota');

        // Marcado de pagos vencidos que ya no deben quedar como pendientes operativos
        $schedule->command('orders:mark-expired-payments --days=3 --max-days=30')
            ->cron('35 6,12,18 * * *')
            ->timezone('America/Bogota');

        // Despacha a cola los pedidos que sí se van a procesar antes de que el RPA lea S3
        $schedule->command('orders:dispatch-pending --validate')
            ->cron('45 6,12,18 * * *')
            ->timezone('America/Bogota');

        // Revisión de resultados y errores reportados por el RPA
        $schedule->command('siesa:process-rpa-results')
            ->cron('5,35 * * * *')
            ->withoutOverlapping()
            ->timezone('America/Bogota');

        // Confirmación contra P97: corre después de resultados/P99 para que P97 sea la verdad final
        $schedule->command('siesa:reconcile-p97')
            ->cron('10,40 * * * *')
            ->withoutOverlapping()
            ->timezone('America/Bogota');

        // Alerta temprana: a esta hora ya deberían haber llegado los P97 de las
        // corridas de 7am y 12pm del bot. Si no, probablemente el bot no está corriendo.
        $schedule->command('siesa:check-p97-health --expected=2 --label="1:00 p.m."')
            ->cron('0 13 * * *')
            ->timezone('America/Bogota');

        // Alerta de cierre de día: cubre que solo haya fallado la corrida de las 7pm,
        // que la alerta de la 1pm no puede detectar.
        $schedule->command('siesa:check-p97-health --expected=3 --label="9:00 p.m."')
            ->cron('0 21 * * *')
            ->timezone('America/Bogota');

        // Detecta si el servidor acumula presión de memoria (fuga lenta, ver incidentes
        // de dic 6 y dic 9 de 2026) antes de que llegue a dejarlo sin responder.
        $schedule->command('system:check-memory-pressure --threshold=10 --window=60')
            ->hourly()
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
