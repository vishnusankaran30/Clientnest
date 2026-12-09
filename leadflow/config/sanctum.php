<?php

return [

    // Token only: this API never authenticates from the browser's session cookie.
    'stateful' => [],

    'guard' => [],

    // Minutes until a token stops working (default 30 days).
    'expiration' => (int) env('SANCTUM_EXPIRATION', 60 * 24 * 30),

    // A prefix helps secret scanners spot a leaked token.
    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', 'cn_'),

];
