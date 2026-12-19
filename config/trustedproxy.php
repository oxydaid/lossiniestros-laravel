<?php

return [

    /*
    | Read by Laravel's TrustProxies middleware. Behind a reverse proxy (Cloudflare, nginx) set this,
    | or every visitor shares the proxy's IP in the rate limits. Comma separated IPs, or * for any.
    */
    'proxies' => env('TRUSTED_PROXIES'),

];
