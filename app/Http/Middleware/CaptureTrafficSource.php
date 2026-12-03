<?php

namespace App\Http\Middleware;

use App\Support\TrafficSource;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Mémorise l'origine du visiteur (pages publiques, requêtes GET). */
class CaptureTrafficSource
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET')
            && ! $request->ajax()
            && $request->hasSession()
            && ! $request->is('admin/*', 'sitemap.xml', 'robots.txt', 'llms.txt', 'storage/*', 'build/*', 'up')) {
            TrafficSource::capture($request);
        }

        return $next($request);
    }
}
