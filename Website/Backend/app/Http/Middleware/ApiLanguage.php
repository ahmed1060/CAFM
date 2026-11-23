<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class ApiLanguage
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $language = $request->header('Accept-Language', 'en');

        // Validate language: only allow 'ar' or 'en'
        if (! in_array($language, ['ar', 'en'])) {
            $language = config('app.fallback_locale', 'ar');
        }

        App::setLocale($language);

        return $next($request);
    }
}
