<?php

namespace Tests\Feature\TrackB;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * P1-38 (PROD-05): behind Cloudflare, nginx's real-IP module gives PHP the client's own address,
 * so the app trusts no proxy headers by default. TRUSTED_PROXIES is only for a proxy in front of
 * PHP that doesn't do that, and even then the Host and Prefix headers are never taken from it.
 */
class TrustedProxiesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_trackb/proxy-probe', fn (Request $request) => [
            'ip' => $request->ip(),
            'host' => $request->getHost(),
            'secure' => $request->isSecure(),
            'base' => $request->getBaseUrl(),
        ]);
    }

    private function probe(string $remoteAddr): array
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $remoteAddr])
            ->withHeaders([
                'X-Forwarded-For' => '198.51.100.7',
                'X-Forwarded-Host' => 'evil.example',
                'X-Forwarded-Port' => '8443',
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Prefix' => '/evil',
            ])
            ->getJson('/_trackb/proxy-probe')
            ->assertOk()
            ->json();
    }

    public function test_by_default_forwarded_headers_from_the_client_are_ignored(): void
    {
        config(['trustedproxy.proxies' => null]);

        $seen = $this->probe('203.0.113.10');

        $this->assertSame('203.0.113.10', $seen['ip']);
        $this->assertNotSame('evil.example', $seen['host']);
        $this->assertFalse($seen['secure']);
        $this->assertSame('', $seen['base']);
    }

    public function test_a_configured_proxy_gives_the_client_ip_and_scheme_but_never_the_host_or_prefix(): void
    {
        config(['trustedproxy.proxies' => '127.0.0.1']);

        $seen = $this->probe('127.0.0.1');

        $this->assertSame('198.51.100.7', $seen['ip']);
        $this->assertTrue($seen['secure']);
        $this->assertNotSame('evil.example', $seen['host']);
        $this->assertSame('', $seen['base']);
    }

    public function test_an_address_that_is_not_the_configured_proxy_is_not_trusted(): void
    {
        config(['trustedproxy.proxies' => '127.0.0.1']);

        $seen = $this->probe('203.0.113.10');

        $this->assertSame('203.0.113.10', $seen['ip']);
        $this->assertFalse($seen['secure']);
    }

    public function test_the_proxy_list_comes_from_the_environment(): void
    {
        $this->assertSame(
            ['proxies'],
            array_keys(require base_path('config/trustedproxy.php'))
        );
        $this->assertStringContainsString('TRUSTED_PROXIES=', file_get_contents(base_path('.env.example')));
    }
}
