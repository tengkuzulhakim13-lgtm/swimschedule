<?php

return [

    /*
    | Proxies whose X-Forwarded-* headers are believed (client IP, https, host), read by Laravel's
    | TrustProxies middleware. Empty means none: on a host without a proxy any visitor could fake
    | these headers and get around the IP-based rate limits. Behind a reverse proxy or load
    | balancer, set TRUSTED_PROXIES to its IP addresses or CIDR ranges, comma separated.
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
