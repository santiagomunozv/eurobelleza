<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\OrderReprocessService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ReprocessOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 60;

    public function __construct(
        public int $orderId,
        public ?int $requestedByUserId = null
    ) {}

    public function handle(OrderReprocessService $service): void
    {
        $order = Order::find($this->orderId);

        if (!$order) {
            Log::warning('ReprocessOrderJob: pedido no encontrado', ['order_id' => $this->orderId]);
            return;
        }

        $result = $service->reprocess(
            $order,
            allowActiveRpaProcessing: true,
            trigger: 'bulk_reprocess_all',
            requestedByUserId: $this->requestedByUserId
        );

        if (!$result['success']) {
            Log::warning('ReprocessOrderJob: reproceso masivo omitió un pedido', [
                'order_id' => $this->orderId,
                'message' => $result['message'],
            ]);
        }
    }
}
