<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | The addresses whose X-Forwarded-* headers are honoured, as a comma
    | separated list of IPs or CIDR ranges, or "*" to trust every address.
    | Defaults to the private ranges, which fits a container behind Traefik,
    | nginx or an OpenShift router.
    |
    */

    'proxies' => env('TRUSTED_PROXIES', '10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,127.0.0.1/32,::1/128,fc00::/7'),

];
