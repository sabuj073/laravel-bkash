<?php

return [
    'sandbox' => env('BKASH_SANDBOX', true),

    'app_key' => env('BKASH_APP_KEY'),
    'app_secret' => env('BKASH_APP_SECRET'),
    'username' => env('BKASH_USERNAME'),
    'password' => env('BKASH_PASSWORD'),

    'callback_url' => env('BKASH_CALLBACK_URL', url('/bkash/callback')),
    'success_url' => env('BKASH_SUCCESS_URL', url('/bkash/success')),
    'fail_url' => env('BKASH_FAIL_URL', url('/bkash/fail')),

    'token_cache_ttl' => env('BKASH_TOKEN_CACHE_TTL', 3540),
];
