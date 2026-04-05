<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AllowSallaEmbedding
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
        $response = $next($request);

/*         // إزالة رأس الحماية الذي يمنع الـ Iframe
        if (method_exists($response, 'header')) {
            // إزالة رأس الحماية القديم تماماً والاعتماد على CSP الحديثة
            $response->headers->remove('X-Frame-Options');

            // إضافة سياسة Content-Security-Policy للسماح لـ سلة وكلاود فلير فقط
            $response->header('Content-Security-Policy', "frame-ancestors 'self' https://*.salla.sa https://salla.sa https://*.trycloudflare.com;");
        } */

        return $response;
    }
}
