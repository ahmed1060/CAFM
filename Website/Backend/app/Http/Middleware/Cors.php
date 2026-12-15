<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class Cors
{
    /**
     * SEC-19: only the origins in config('cors.allowed_origins') (V2's own web app) may call the
     * API from a browser. Requests from other origins get no Access-Control-Allow-Origin header,
     * so the browser blocks them. Apps that send no Origin header (mobile) are not affected.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $corsHeaders = [
            'Access-Control-Allow-Methods' => 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization, X-Requested-With, Accept, Origin, Accept-Language, X-License-Key, X-FCM-Token, X-Platform, X-Device-Name',
            // Let the SPA read download filenames / content type from blob responses.
            'Access-Control-Expose-Headers' => 'Content-Disposition, Content-Type, X-Export-Filename, X-Export-Row-Count, X-Export-Sheet-Count',
            'Access-Control-Max-Age' => '86400',
            'Vary' => 'Origin',
        ];

        $origin = $request->headers->get('Origin');
        if ($origin !== null && self::allows($origin)) {
            $corsHeaders['Access-Control-Allow-Origin'] = $origin;
        }

        if ($request->isMethod('OPTIONS')) {
            return response('', 204)->withHeaders($corsHeaders);
        }

        try {
            $response = $next($request);
        } catch (Throwable $e) {
            /** @var \Illuminate\Contracts\Debug\ExceptionHandler $handler */
            $handler = app(\Illuminate\Contracts\Debug\ExceptionHandler::class);
            $response = $handler->render($request, $e);
        }

        foreach ($corsHeaders as $key => $value) {
            $response->headers->set($key, $value);
        }

        return $response;
    }

    public static function allows(string $origin): bool
    {
        $allowed = (array) config('cors.allowed_origins', []);

        return in_array('*', $allowed, true) || in_array(rtrim($origin, '/'), $allowed, true);
    }
}
