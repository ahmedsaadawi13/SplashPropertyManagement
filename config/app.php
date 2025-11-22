<?php
// FILE: /config/app.php

return [
    'name' => $_ENV['APP_NAME'] ?? 'SplashProperty',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => ($_ENV['APP_DEBUG'] ?? 'false') === 'true',
    'url' => $_ENV['BASE_URL'] ?? 'http://localhost',
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'UTC'
];
