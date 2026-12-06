<?php

namespace App\Services;

use App\Enums\OrderStatusEnum;
use App\Jobs\ProcessShopifyOrder;
use App\Models\Order;
use App\Services\Shopify\ShopifyApiClient;
use Exception;

class OrderReprocessService
{
    public function __construct(
        private OrderConfigurationValidator $configValidator,
        private OrderLogService $orderLogService,
        private ShopifyApiClient $shopifyApiClient
    ) {}

    /**
     * Refresca el pedido desde Shopify, valida pago/configuración, lo pasa a
     * pending y despacha el job que genera y sube el archivo plano a Siesa.
     *
     * $allowActiveRpaProcessing existe porque el reproceso individual del panel
     * bloquea rpa_processing (podría estar siendo tocado ahora mismo por una
     * corrida activa del bot), pero el reproceso masivo lo incluye a propósito.
     */
    public function reprocess(
        Order $order,
        bool $allowActiveRpaProcessing = false,
        string $trigger = 'manual_panel_single',
        ?int $requestedByUserId = null
    ): array {
        if ($order->status === OrderStatusEnum::COMPLETED) {
            return [
                'success' => false,
                'message' => 'El pedido ya está completado y no requiere reproceso.',
            ];
        }

        if ($order->status === OrderStatusEnum::RPA_PROCESSING && !$allowActiveRpaProcessing) {
            return [
                'success' => false,
                'message' => 'El pedido está siendo procesado por el RPA y no admite reproceso manual.',
            ];
        }

        try {
            if ($this->shopifyApiClient->needsTokenRefresh()) {
                $this->shopifyApiClient->refreshAccessToken();
            }

            $freshData = $this->shopifyApiClient->getOrderById($order->shopify_order_id);

            if (!$freshData) {
                return [
                    'success' => false,
                    'message' => "No se pudo obtener el pedido #{$order->shopify_order_number} desde Shopify.",
                ];
            }

            $order->order_json = $freshData;
            $order->save();
        } catch (Exception $e) {
            $this->orderLogService->logError($order, 'Error consultando pedido en Shopify para reproceso', [
                'trigger' => $trigger,
                'requested_by_user_id' => $requestedByUserId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => "No se pudo actualizar el pedido desde Shopify: {$e->getMessage()}",
            ];
        }

        $financialStatus = $order->order_json['financial_status'] ?? null;
        if ($financialStatus !== 'paid') {
            $this->orderLogService->logWarning($order, 'Reproceso bloqueado por pago no confirmado', [
                'trigger' => $trigger,
                'requested_by_user_id' => $requestedByUserId,
                'financial_status' => $financialStatus,
            ]);

            return [
                'success' => false,
                'message' => "El pedido #{$order->shopify_order_number} no está pagado en Shopify. Estado de pago: {$financialStatus}",
            ];
        }

        $validation = $this->configValidator->validate($order->order_json);
        if (!$validation['valid']) {
            $this->orderLogService->logWarning($order, 'Reproceso bloqueado por configuración incompleta', [
                'trigger' => $trigger,
                'requested_by_user_id' => $requestedByUserId,
                'errors' => $validation['errors'],
                'details' => $validation['details'],
            ]);

            return [
                'success' => false,
                'message' => $validation['errors'][0] ?? 'No fue posible reprocesar el pedido por configuración incompleta.',
            ];
        }

        $previousStatus = $order->status->value;

        $order->update([
            'status' => 'pending',
            'error_message' => null,
            'processed_at' => null,
            'attempts' => 0,
        ]);

        $this->orderLogService->logInfo($order, 'Reproceso solicitado', [
            'trigger' => $trigger,
            'requested_by_user_id' => $requestedByUserId,
            'previous_status' => $previousStatus,
            'new_status' => 'pending',
            'order_json_refreshed' => true,
        ]);

        ProcessShopifyOrder::dispatch($order->fresh());

        return [
            'success' => true,
            'message' => "Pedido #{$order->shopify_order_number} enviado a reproceso.",
        ];
    }
}
