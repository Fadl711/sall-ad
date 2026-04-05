<?php

namespace App\Http\Middleware;

use App\Models\OauthToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SallaIntrospectToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $token = $request->query('token');

        if ($token) {
            try {
                // 1. الاتصال بـ API سلة للتحقق من التوكن (Introspect)
                $response = Http::withHeaders([
                    'S-Source' => config('services.salla.app_id'),
                    'Accept'   => 'application/json',
                ])->post('https://api.salla.dev/exchange-authority/v1/introspect', [
                    'token' => $token,
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $merchantId = $data['data']['merchant_id'] ?? null;

                    if ($merchantId) {
                        // 2. البحث عن التاجر في قاعدة بياناتنا
                        $oauthToken = OauthToken::where('merchant', $merchantId)->first();

                        if ($oauthToken && $oauthToken->user_id) {
                            // 3. تسجيل الدخول التلقائي للتاجر الصحيح
                            Auth::loginUsingId($oauthToken->user_id);
                            Log::info("Silent Login successful for Merchant ID: {$merchantId}");
                        }
                    }
                } else {
                    Log::error("Salla Introspection failed: " . $response->body());
                }
            } catch (\Exception $e) {
                Log::error("Salla Introspection Error: " . $e->getMessage());
            }
        }

        return $next($request);
    }
}
