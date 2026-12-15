<?php

namespace Tests\Feature\Security;

use App\Http\Middleware\Cors;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * P1-17 / SEC-19: browsers may call the API only from V2's own web app.
 */
class AllowedOriginsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cors.allowed_origins' => ['https://app.example.test']]);
    }

    public function test_own_web_app_gets_the_cors_header(): void
    {
        $this->withHeaders(['Origin' => 'https://app.example.test'])
            ->postJson('/api/v1/auth/reset-password', [])
            ->assertHeader('Access-Control-Allow-Origin', 'https://app.example.test');
    }

    public function test_other_origins_are_not_allowed(): void
    {
        $response = $this->withHeaders(['Origin' => 'https://evil.example.test'])
            ->postJson('/api/v1/auth/reset-password', []);

        // With a single allowed origin Laravel's CORS layer always names that origin, which the
        // browser then refuses for any other site. It must never be * or the caller's origin.
        $this->assertNotSame('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('https://evil.example.test', $response->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_requests_without_an_origin_still_work(): void
    {
        // A request with no Origin (the mobile app) is not blocked: it reaches validation.
        $this->postJson('/api/v1/auth/reset-password', [])->assertUnprocessable();
    }

    public function test_preflight_from_other_origin_is_not_allowed(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'https://evil.example.test',
            'Access-Control-Request-Method' => 'POST',
        ])->options('/api/v1/auth/login');

        $this->assertNotSame('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('https://evil.example.test', $response->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_defaults_are_not_a_wildcard(): void
    {
        $cors = require base_path('config/cors.php');
        $reverb = require base_path('config/reverb.php');

        $this->assertNotContains('*', $cors['allowed_origins']);
        $this->assertNotContains('*', $reverb['apps']['apps'][0]['allowed_origins']);
        $this->assertFalse(Cors::allows('https://evil.example.test'));
    }
}
