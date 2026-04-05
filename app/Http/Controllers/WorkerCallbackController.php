<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\OauthToken;
use App\Models\EnhancementJob;

class WorkerCallbackController extends Controller
{
    /**
     * This method receives the completed image from the Cloudflare Worker.
     */
    public function handle(Request $request)
    {
        $productId = $request->input('product_id');
        $merchantId = $request->input('merchant_id');
        $enhancedImageUrl = $request->input('enhanced_image_url');
        $jobId = $request->input('job_id');
        $status = $request->input('status', 'completed');
        $error = $request->input('error');

        Log::info("🎉 Worker Callback received! Product: {$productId}, Status: {$status}, JobID: {$jobId}");

        if ($status === 'failed') {
            if ($jobId) {
                $job = EnhancementJob::find($jobId);
                if ($job) {
                    $job->update(['status' => 'failed']);
                    Log::error("❌ Enhancement Job [{$jobId}] failed: {$error}");
                }
            }
            return response()->json(['success' => true, 'message' => 'Failure recorded']);
        }

        if (!$productId || !$merchantId || !$enhancedImageUrl) {
            Log::warning("Callback received with missing data.");
            return response()->json(['error' => 'Missing data in callback'], 400);
        }

        // 1. Handle UI Manual Request (Polling)
        if ($jobId) {
            $job = EnhancementJob::find($jobId);
            if ($job) {
                $job->update([
                    'status' => 'completed',
                    'enhanced_image_url' => $enhancedImageUrl
                ]);
                Log::info("✅ Enhancement Job [{$jobId}] marked as completed in database.");
                return response()->json(['success' => true, 'message' => 'Job status updated in database']);
            } else {
                Log::warning("⚠️ Job ID [{$jobId}] not found in database.");
            }
        }

        // 2. Handle Automation (Webhook product.created)
        $token = OauthToken::where('merchant', $merchantId)->first();

        if (!$token) {
            Log::warning("⚠️ Merchant token not found for ID: {$merchantId}");
            return response()->json(['error' => 'Merchant token not found'], 404);
        }

        Log::info("🔄 Updating product [{$productId}] image in Salla automatically...");

        try {
            // Update the product image using Salla API
            $response = Http::withToken($token->access_token)
                ->put("https://api.salla.dev/admin/v2/products/{$productId}", [
                    'images' => [
                        ['original' => $enhancedImageUrl]
                    ]
                ]);

            if ($response->successful()) {
                Log::info("✅ Product [{$productId}] image updated successfully in Salla!");
                return response()->json([
                    'success' => true,
                    'message' => 'Product image updated in Salla!'
                ]);
            } else {
                Log::error("❌ Salla API error: " . $response->body());
                return response()->json([
                    'error' => 'Salla API returned error',
                    'details' => $response->json()
                ], $response->status());
            }
        } catch (\Exception $e) {
            Log::error("❌ Exception updating product: " . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
