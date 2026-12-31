<?php

namespace App\Http\Middleware;

use App\Enums\SystemLogAction;
use App\Support\Audit\AuditTrail;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Step 5.3: data that leaves the system in a file leaves a line, with the filters it was asked for.
 * Import templates and QR codes hold no data of the system.
 */
class LogDataExports
{
    public function __construct(private AuditTrail $audit)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $isFile = $response instanceof BinaryFileResponse || $response instanceof StreamedResponse;
        if ($isFile && $response->isSuccessful() && $request->user() && preg_match('/export/', $request->path())) {
            $this->audit->write(SystemLogAction::DATA_EXPORTED, null, metadata: [
                'what' => preg_replace('#^api/#', '', $request->path()),
                'filters' => array_filter($request->query(), fn ($value) => $value !== null && $value !== '') ?: null,
            ]);
        }

        return $response;
    }
}
