<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted proxies
    |--------------------------------------------------------------------------
    |
    | Addresses (comma separated, CIDR allowed) of proxies that sit in front of PHP
    | and whose X-Forwarded-For and X-Forwarded-Proto headers the app may believe.
    |
    | Leave it empty on the V2 server: nginx's real-IP module (deploy/nginx/
    | cloudflare-realip.conf) already gives PHP the client's own address, and
    | nginx terminates TLS itself. Set it only when another proxy forwards to PHP
    | without doing that, for example 127.0.0.1 when one nginx site proxies to
    | another on the same machine.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
