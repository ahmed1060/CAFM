<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        // P1-37 (plan 1.I, observability): send reported errors to error tracking. The package
        // (sentry/sentry-laravel) comes with Track B's branch and sends nothing without a DSN;
        // until it is installed this does nothing.
        $this->reportable(function (Throwable $e) {
            if (class_exists(\Sentry\Laravel\Integration::class)) {
                \Sentry\Laravel\Integration::captureUnhandledException($e);
            }
        });
    }

    /**
     * An API address answers 401 whatever the client accepts. Without this, a request that doesn't
     * ask for JSON is sent to a "login" page the backend doesn't have, and gets a 500.
     */
    protected function unauthenticated($request, AuthenticationException $exception)
    {
        if ($request->is('api/*')) {
            return response()->json(['message' => $exception->getMessage()], 401);
        }

        return parent::unauthenticated($request, $exception);
    }
}
