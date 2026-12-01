<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * www.lshubs.com -> lshubs.com (301). Sem isso o "www" caía na busca de
 * loja (subdomínio "www") e dava 404 -- ruim pra quem digita com www e
 * pro Google, que testa as duas formas do endereço.
 */
class RedirectWwwToApex
{
    public function handle(Request $request, Closure $next): Response
    {
        $base = config('ardesk.base_domain');

        if (strtolower($request->getHost()) === 'www.'.$base) {
            return redirect()->away('https://'.$base.$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
