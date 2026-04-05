<?php

/**
 * Manual OAuth Token Fetcher (Updated Redirect URI)
 * 
 * Open this URL in browser:
 * https://YOUR-TUNNEL-URL/salla/fyemen/public/get-token
 */

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

// Step 1: Redirect to Salla authorization page using the OFFICIAL redirect URI
Route::get('/get-token', function () {
    $clientId = env('SALLA_OAUTH_CLIENT_ID');
    // Using the exact redirect URI registered with Salla from .env
    $redirectUri = rtrim(env('SALLA_OAUTH_CLIENT_REDIRECT_URI'), '/');
    
    $authUrl = "https://accounts.salla.sa/oauth2/auth?" . http_build_query([
        'client_id' => $clientId,
        'response_type' => 'code',
        'redirect_uri' => $redirectUri,
        'scope' => 'offline_access',
        'state' => csrf_token(),
    ]);
    
    Log::info("🔗 Redirecting to Salla OAuth: {$authUrl}");
    
    return redirect($authUrl);
});

// Step 2: Intercept the official /oauth/callback route
// Since OAuthController is commented/guarded behind Easy mode, we handle it here
Route::get('/oauth/callback', function (Request $request) {
    $code = $request->get('code');
    $redirectUri = rtrim(env('SALLA_OAUTH_CLIENT_REDIRECT_URI'), '/');
    
    if (!$code) {
        return "❌ No authorization code received. Error: " . $request->get('error', 'unknown');
    }
    
    Log::info("🔑 Got authorization code from official redirect URL!");
    
    // Exchange code for access token
    $response = \Illuminate\Support\Facades\Http::asForm()
        ->post('https://accounts.salla.sa/oauth2/token', [
            'client_id' => env('SALLA_OAUTH_CLIENT_ID'),
            'client_secret' => env('SALLA_OAUTH_CLIENT_SECRET'),
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri, // Must match EXACTLY what was sent in Step 1
            'scope' => 'offline_access',
        ]);
    
    if ($response->failed()) {
        Log::error("❌ Token exchange failed: " . $response->body());
        return "❌ Failed to exchange code for token: " . $response->body();
    }
    
    $tokenData = $response->json();
    Log::info("✅ Token received!");
    
    // Get store info
    $storeResponse = \Illuminate\Support\Facades\Http::withToken($tokenData['access_token'])
        ->get('https://api.salla.dev/admin/v2/store/info');
    
    $merchantId = 'unknown';
    $storeName = 'Salla Merchant';
    $email = 'merchant@salla.sa';
    
    if ($storeResponse->ok()) {
        $storeData = $storeResponse->json();
        $merchantId = $storeData['data']['id'] ?? 'unknown';
        $storeName = $storeData['data']['name'] ?? 'Salla Merchant';
        $email = $storeData['data']['email'] ?? 'merchant@salla.sa';
    }
    
    // Save user and token
    $user = \App\Models\User::firstOrCreate(
        ['email' => $email],
        [
            'name' => $storeName,
            'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random()),
        ]
    );
    
    $user->token()->delete();
    $user->token()->create([
        'merchant' => $merchantId,
        'access_token' => $tokenData['access_token'],
        'expires_in' => $tokenData['expires_in'] ?? 1209600,
        'refresh_token' => $tokenData['refresh_token'] ?? '',
    ]);
    
    Log::info("🎉 Token saved to database for merchant {$merchantId}!");
    
    return "
        <h1 style='color:green;text-align:center;margin-top:100px;'>🎉 تم بنجاح!</h1>
        <p style='text-align:center;font-size:20px;'>
            تم حفظ التوكن بنجاح لمتجر: <strong>{$storeName}</strong><br>
            Merchant ID: <strong>{$merchantId}</strong>
        </p>
        <p style='text-align:center;'>يمكنك الآن إغلاق هذه الصفحة والعودة للتطوير 🚀</p>
    ";
})->withoutMiddleware(['auth']);
