<?php

/*
| On a host such as Railway the app sits behind a proxy that handles HTTPS. Without
| this, every visitor appears to have the proxy's IP address (so they share one rate
| limit) and requests look like plain http.
|
| Laravel's TrustProxies middleware reads this value. Leave TRUSTED_PROXIES empty when
| there is no proxy, otherwise visitors could fake their IP address with a header.
| "*" trusts whichever machine connected to the app: only safe if the app can be
| reached through the host's proxy alone.
*/

return [
    'proxies' => env('TRUSTED_PROXIES'),
];
