<?php

namespace Tests\Feature;

use Illuminate\Routing\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RemovedDebugRoutesTest extends TestCase
{
    #[DataProvider('debugPaths')]
    public function test_removed_debug_route_returns_not_found(string $path): void
    {
        $routes = $this->app['router']->getRoutes()->getRoutes();

        // Check registration before dispatch so a regression cannot run a debug handler.
        $this->assertNotContains($path, array_map(fn (Route $route) => $route->uri(), $routes));

        $this->getJson('/'.$path)->assertNotFound();
    }

    public static function debugPaths(): array
    {
        return [
            'notification mail' => ['api/v1/test-notification-mail'],
            'broadcast' => ['api/v1/test-reverb'],
        ];
    }
}
