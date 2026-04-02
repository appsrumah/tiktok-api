<?php

return [
    'app_key'       => env('TTS_APP_KEY', ''),
    'app_secret'    => env('TTS_APP_SECRET', ''),
    'api_base_url'  => env('TTS_API_BASE_URL', 'https://open-api.tiktokglobalshop.com'),
    'auth_base_url' => env('TTS_AUTH_BASE_URL', 'https://auth.tiktok-shops.com'),
    'redirect_uri'  => env('TTS_REDIRECT_URI', 'https://oleh2indonesia.com/tiktok-auth/callback.php'),
    'default_version' => env('TTS_DEFAULT_VERSION', '202309'),
];
