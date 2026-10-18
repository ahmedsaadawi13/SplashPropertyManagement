<?php
// FILE: /config/app.php

return array(
    'name' => env('APP_NAME', 'SplashProperty'),
    'env' => env('APP_ENV', 'production'),
    'debug' => env('APP_DEBUG', 'false') === 'true',
    'url' => rtrim(env('BASE_URL', ''), '/'),
    'upload_max_bytes' => (int) env('UPLOAD_MAX_BYTES', 10485760),
    'api_rate_limit_per_minute' => (int) env('API_RATE_LIMIT_PER_MINUTE', 60),
    'login_max_attempts' => (int) env('LOGIN_MAX_ATTEMPTS', 5),
    'login_lockout_minutes' => (int) env('LOGIN_LOCKOUT_MINUTES', 15),
    'invoice_lead_days' => (int) env('INVOICE_LEAD_DAYS', 5),
);
