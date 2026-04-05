<?php

namespace App\Actions\Product;

use App\Actions\BaseAction;

/**
 * @property string merchant example "1029864349"
 * @property string created_at example "Wed Jun 30 2021 12:16:25 GMT+030"
 * @property string event example "product.created"
 * @property array data @see
 *     https://docs.salla.dev/docs/merchent/openapi.json/components/schemas/ProductsWebhookResponse
 */
class Created extends BaseAction
{
    public function handle()
    {
        $mainImageUrl = $this->data['main_image'] ?? null;
        $productId = $this->data['id'] ?? null;

        \Illuminate\Support\Facades\Log::info('📸 New Product Created. Image URL: ' . $mainImageUrl);

        if ($mainImageUrl && $productId) {
            $workerService = new \App\Services\CloudflareWorkerService();
            $workerService->dispatchImageEnhancement($mainImageUrl, (string)$productId, (string)$this->merchant);
        }
    }
}
