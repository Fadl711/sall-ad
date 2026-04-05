<?php

namespace App\Http\Controllers;

use App\Services\SallaAuthService;
use Illuminate\Http\Request;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;

class OAuthController extends Controller
{
    /**
     * @var SallaAuthService
     */
    private $service;

    public function __construct(SallaAuthService $service)
    {
        $this->service = $service;
    }

    public function redirect()
    {
        return redirect($this->service->getProvider()->getAuthorizationUrl());
    }

    public function callback(Request $request)
    {
        // تم إزالة قيد isEasyMode للسماح بالمصادقة في جميع الأوضاع إذا وصل كود
        // abort_if($this->service->isEasyMode(), 401,'The Authorization mode is not supported');

        // Try to obtain an access token by utilizing the authorisations code grant.
        try {
            $token = $this->service->getAccessToken('authorization_code', [
                'code' => $request->code ?? ''
            ]);

            /** @var \Salla\OAuth2\Client\Provider\SallaUser $userResource */
            $userResource = $this->service->getResourceOwner($token);
            $merchantId = $userResource->getStoreID();
            $email = $userResource->getEmail();

            // 1. البحث عن المستخدم أو إنشاؤه (عبر البريد الإلكتروني)
            $user = \App\Models\User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $userResource->getName(),
                    'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(24))
                ]
            );

            // 2. تسجيل الدخول فوراً وبشكل دائم (Remember Me) لتثبيت الجلسة في الـ Iframe
            auth()->login($user, true);

            // 3. تحديث أو إنشاء التوكن وربطه بالتاجر الصحيح (Merchant ID)
            \App\Models\OauthToken::updateOrCreate(
                ['merchant' => $merchantId],
                [
                    'user_id'       => $user->id,
                    'access_token'  => $token->getToken(),
                    'expires_in'    => $token->getExpires(),
                    'refresh_token' => $token->getRefreshToken()
                ]
            );

            // 4. التوجه للوحة التحكم بفرحة النجاح 🥳
            return redirect('/dashboard');
        } catch (IdentityProviderException $e) {
            // Failed to get the access token or merchant details.
            // show an error message to the merchant with good UI
            return redirect('/dashboard')->withStatus($e->getMessage());
        }
    }
}
