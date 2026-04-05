<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\EnhancementJob;
use App\Services\CloudflareWorkerService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EnhanceController extends Controller
{
    private $workerService;

    public function __construct(CloudflareWorkerService $workerService)
    {
        $this->middleware('auth');
        $this->workerService = $workerService;
    }

    /**
     * Start a new enhancement job from the UI.
     */
    public function enhance(Request $request)
    {
        $request->validate([
            'product_id' => 'required|string',
            'original_image_url' => 'required|url',
            'style_id' => 'required|string|in:marble,nature,studio,arabic',
        ]);

        $user = auth()->user();
        $token = $user->token;

        if (!$token) {
            return response()->json(['error' => 'No Salla token found for this user.'], 403);
        }

        // Create the job in DB
        $job = EnhancementJob::create([
            'merchant_id' => $token->merchant,
            'product_id' => $request->product_id,
            'style_id' => $request->style_id,
            'original_image_url' => $request->original_image_url,
            'status' => 'pending'
        ]);

        // Dispatch to worker with the specific style and job_id
        $this->workerService->dispatchImageEnhancement(
            $request->original_image_url,
            $request->product_id,
            $token->merchant,
            $job->id,
            $request->style_id
        );

        return response()->json([
            'success' => true,
            'job_id' => $job->id,
            'status' => 'pending'
        ]);
    }

    /**
     * Check the status of an enhancement job (Polling).
     */
    public function status($jobId)
    {
        $job = EnhancementJob::findOrFail($jobId);

        return response()->json([
            'job_id' => $job->id,
            'status' => $job->status,
            'enhanced_image_url' => $job->enhanced_image_url,
            'error' => $job->error,
        ]);
    }

    /**
     * Apply the enhanced image to the Salla store.
     */
    public function apply(Request $request)
    {
        $request->validate([
            'job_id' => 'required|exists:enhancement_jobs,id',
        ]);

        $job = EnhancementJob::findOrFail($request->job_id);

        if ($job->status !== 'completed' || !$job->enhanced_image_url) {
            return response()->json(['error' => 'Job not completed yet.'], 400);
        }

        $user = auth()->user();
        $token = $user->token;

        Log::info("🚀 Applying Enhanced Image for Product [{$job->product_id}]");

        try {
            $response = Http::withToken($token->access_token)
                ->put("https://api.salla.dev/admin/v2/products/{$job->product_id}", [
                    'images' => [
                        ['original' => $job->enhanced_image_url]
                    ]
                ]);

            if ($response->successful()) {
                Log::info("✅ Successfully applied image to Salla!");
                return response()->json([
                    'success' => true,
                    'message' => 'Image applied to Salla successfully!'
                ]);
            } else {
                Log::error("❌ Failed to apply image: " . $response->body());
                return response()->json(['error' => 'Failed to applied image.'], 500);
            }
        } catch (\Exception $e) {
            Log::error("❌ Error applying image: " . $e->getMessage());
            return response()->json(['error' => 'Server error'], 500);
        }
    }
}
