<?php

namespace App\Services;

use App\Enums\OrderStatusEnum;
use App\Jobs\ReprocessOrderJob;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class BulkOrderReprocessService
{
    private const STATUSES = [
        OrderStatusEnum::FAILED->value,
        OrderStatusEnum::SIESA_ERROR->value,
        OrderStatusEnum::SENT_TO_SIESA->value,
        OrderStatusEnum::RPA_PROCESSING->value,
    ];

    public function dateFrom(): \Illuminate\Support\Carbon
    {
        return now()->startOfMonth()->subDays(7);
    }

    public function matchingQuery(): Builder
    {
        return Order::query()
            ->whereIn('status', self::STATUSES)
            ->where('created_at', '>=', $this->dateFrom());
    }

    public function countMatching(): int
    {
        return $this->matchingQuery()->count();
    }

    /**
     * Borra todo el contenido de la carpeta "pedidos" en S3 y despacha, en cola,
     * el reproceso (refresco Shopify + validación + pending + generación de
     * archivo) de cada pedido que cumpla el conjunto fijo de estados y la
     * ventana de fechas (mes actual + última semana del mes anterior).
     */
    public function dispatch(?int $requestedByUserId = null): int
    {
        $orderIds = $this->matchingQuery()->pluck('id');

        $this->purgePedidosFolder();

        foreach ($orderIds as $orderId) {
            ReprocessOrderJob::dispatch($orderId, $requestedByUserId);
        }

        return $orderIds->count();
    }

    private function purgePedidosFolder(): void
    {
        $disk = Storage::disk('siesa_pedidos');
        $files = $disk->allFiles();

        if (empty($files)) {
            return;
        }

        $disk->delete($files);

        Log::info('Reproceso masivo: carpeta pedidos de S3 purgada', [
            'files_deleted' => count($files),
        ]);
    }
}
