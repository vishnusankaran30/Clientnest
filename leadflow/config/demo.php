<?php

/*
| Public demo deployment (e.g. on Render's free plan).
|
| DEMO_MODE=true shows a banner, prints the demo login on the sign-in page, blocks
| email/password/2FA changes for the demo account, turns off photo uploads and
| lets "php artisan demo:reset" run. Never enable it on a site with real data:
| demo:reset wipes the whole database.
*/
return [
    'enabled' => (bool) env('DEMO_MODE', false),

    // Created by DemoSeeder (email is fixed there). Printed on the login page in demo mode.
    'email' => 'demo@clientnest.test',
    'password' => env('DEMO_PASSWORD', 'Demo@1234'),

    // The free web disk is wiped on every deploy and restart, so uploaded photos
    // would vanish. Off by default in demo mode; set AVATAR_UPLOADS=true to override.
    'avatar_uploads' => (bool) env('AVATAR_UPLOADS', ! env('DEMO_MODE', false)),
];
