<?php

namespace App\Http\Controllers;

use App\Services\SallaAuthService;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * @var SallaAuthService
     */
    private $salla;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(SallaAuthService $salla)
    {
        // تم إزالة auth middleware للسماح بالتحقق يدويًا ودعم الـ Iframe
        $this->salla = $salla;
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable|\Illuminate\Http\RedirectResponse
     * @throws IdentityProviderException
     */
    public function __invoke()
    {
        $products = [];
        $store = null;
        
        $user = auth()->user();

        if (!$user) {
            return view('auth.redirect-to-salla');
        }

        $token = $user->token;
        
        if ($token) {
            $this->salla->forUser($user);
            $this->salla->token = $token;

            try {
                $this->salla->getNewAccessToken();
            } catch (IdentityProviderException $exception) {
                return view('auth.redirect-to-salla');
            }

            $store = $this->salla->getStoreDetail();
            $products = $this->salla->request('GET', 'https://api.salla.dev/admin/v2/products')['data'];
        }

        return view('dashboard', [
            'products' => array_slice($products, 0, min(8, count($products))),
            'store'    => $store
        ]);
    }
}
