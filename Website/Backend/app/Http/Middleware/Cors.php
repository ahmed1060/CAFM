<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class Cors
{
    /**
     * Allow any origin to call the API. Uses * so anyone can connect.
     * Note: With * you cannot use Access-Control-Allow-Credentials (cookies);
     * Bearer token in Authorization header works fine.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $corsHeaders = [
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization, X-Requested-With, Accept, Origin, Accept-Language, X-License-Key, X-FCM-Token, X-Platform, X-Device-Name',
            // Let the SPA read download filenames / content type from blob responses.
            'Access-Control-Expose-Headers' => 'Content-Disposition, Content-Type, X-Export-Filename, X-Export-Row-Count, X-Export-Sheet-Count',
            'Access-Control-Max-Age' => '86400',
        ];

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
}
