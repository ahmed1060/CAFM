<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * Left null so the list comes from config/trustedproxy.php (TRUSTED_PROXIES),
     * which is empty on the V2 server: nginx's real-IP module already gives PHP
     * the client's address (P1-38, PROD-05).
     *
     * @var array<int, string>|string|null
     */
    protected $proxies;

    /**
     * The headers that should be used to detect proxies.
     *
     * Only the client's address and the scheme. The host, port and prefix are
     * never taken from a forwarded header, so generated links (password resets,
     * signed file links) always use the real host (P1-38).
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_PROTO;
}
