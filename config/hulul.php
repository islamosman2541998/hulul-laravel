<?php

return [
    // Dashboard URL path (spec 7.1). Change it in .env to hide the dashboard behind another path.
    'admin_path' => env('ADMIN_PATH', 'admin'),

    // 301 from http://, www. and /index.php/ to the APP_URL address. On by default in production only.
    'canonical_redirect' => (bool) env('CANONICAL_REDIRECT', env('APP_ENV') === 'production'),
];
