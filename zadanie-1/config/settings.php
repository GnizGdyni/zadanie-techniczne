<?php

declare(strict_types=1);

return [
    'displayErrorDetails' => (getenv('APP_ENV') ?: 'local') !== 'production',
    'db' => [
        'host' => getenv('DB_HOST') ?: 'db',
        'port' => getenv('DB_PORT') ?: '5432',
        'name' => getenv('DB_NAME') ?: 'reservations',
        'user' => getenv('DB_USER') ?: 'app',
        'password' => getenv('DB_PASSWORD') ?: 'app',
    ],
];
