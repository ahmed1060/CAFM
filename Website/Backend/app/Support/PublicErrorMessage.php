<?php

namespace App\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * SEC-18: clients never see raw exception text (SQL, file paths, storage errors).
 *
 * Messages written for users (validation, authorization, 4xx HTTP errors) pass through.
 * Anything else is logged in full with a short reference, and the client gets a generic
 * message with that reference, so support can find the log line.
 */
final class PublicErrorMessage
{
    public static function for(Throwable $e, string $generic): string
    {
        if (self::isWrittenForUsers($e)) {
            return $e->getMessage();
        }

        $reference = Str::upper(Str::random(8));
        Log::error($generic, ['reference' => $reference, 'exception' => $e]);

        return rtrim($generic, '.').'. Reference: '.$reference;
    }

    private static function isWrittenForUsers(Throwable $e): bool
    {
        if ($e->getMessage() === '') {
            return false;
        }

        return $e instanceof ValidationException
            || $e instanceof AuthorizationException
            || ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500);
    }
}
