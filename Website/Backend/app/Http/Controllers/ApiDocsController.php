<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\Response;

/**
 * SEC-19: serves the API reference only when config('api-docs.enabled') is true.
 */
class ApiDocsController extends Controller
{
    public function index(): Response
    {
        return $this->file(resource_path('api-docs/index.html'), 'text/html; charset=UTF-8');
    }

    public function spec(): Response
    {
        return $this->file(base_path('docs/api/openapi.json'), 'application/json');
    }

    private function file(string $path, string $type): Response
    {
        abort_unless(config('api-docs.enabled') && is_file($path), 404);

        return response((string) file_get_contents($path), 200, ['Content-Type' => $type, 'Cache-Control' => 'no-store']);
    }
}
