<?php

namespace App\Http\Middleware;

use App\Support\ErrorTranslations;
use Closure;
use Illuminate\Http\JsonResponse;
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
        // The best of the supported languages for the Accept-Language header, as browsers and the
        // apps send it ("ar", "en-US", "en-US,en;q=0.9"). English when the header is missing or
        // names neither (P1-24, BE-06; the owner chose English as the default on 2026-12-15).
        $supported = ['en', 'ar'];
        $language = $request->getPreferredLanguage($supported);

        App::setLocale(in_array($language, $supported, true) ? $language : 'en');

        $response = $next($request);

        // The reason for a refusal, in the user's language: one place for every way it is thrown.
        if (App::getLocale() !== 'en' && $response instanceof JsonResponse && $response->getStatusCode() >= 400) {
            $body = $response->getData(true);
            if (is_array($body)) {
                $response->setData(ErrorTranslations::reply($body, App::getLocale()));
            }
        }

        return $response;
    }
}
