<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CloudflareWorkerService
{
    /**
     * Sends the image details to the Cloudflare Worker which acts as our async proxy.
     */
    public function dispatchImageEnhancement(string $imageUrl, string $productId, string $merchantId, ?string $jobId = null, string $style = 'auto')
    {
        $workerUrl = env('CLOUDFLARE_WORKER_URL', 'https://placeholder.workers.dev');

        Log::info("Dispatching image to CF Worker for product [{$productId}], style: {$style}, jobId: {$jobId}...");

        try {
            Http::timeout(30)->retry(3, 100)->post($workerUrl, [
                'image_url' => $imageUrl,
                'product_id' => $productId,
                'merchant_id' => $merchantId,
                'job_id' => $jobId,
                'style' => $style,
                'callback_url' => url('/api/worker-callback')
            ]);
            
            Log::info("Successfully dispatched to CF Worker.");
        } catch (\Exception $e) {
            Log::error("Failed to connect to CF Worker for product [{$productId}]: " . $e->getMessage());
        }
    }
}
