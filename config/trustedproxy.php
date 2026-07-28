<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Set this to the proxy IPs or CIDRs used by the deployment edge. The
    | application remains strict by default and only trusts forwarded headers
    | when the environment explicitly configures a proxy.
    |
    */
    'proxies' => env('TRUSTED_PROXIES'),
];
