<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Reverse Proxies (Nginx / Docker / Cloud Run)
    |--------------------------------------------------------------------------
    |
    | Comma-separated list of proxy IPs/CIDRs or "*" when running behind a
    | managed ingress (such as Google Cloud Run) where direct client bypass is
    | blocked at the network edge.
    |
    */

    'proxies' => env('TRUSTED_PROXIES', '127.0.0.1,::1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16'),

];
