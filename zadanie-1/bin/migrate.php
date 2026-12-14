<?php

declare(strict_types=1);

$dsn = sprintf(
    'pgsql:host=%s;port=%s;dbname=%s',
    getenv('DB_HOST') ?: 'db',
    getenv('DB_PORT') ?: '5432',
    getenv('DB_NAME') ?: 'reservations'
);

$pdo = new PDO(
    $dsn,
    getenv('DB_USER') ?: 'app',
    getenv('DB_PASSWORD') ?: 'app',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

$pdo->exec(file_get_contents(__DIR__ . '/../database/migrations/001_init.sql'));
$pdo->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));

echo "Database ready.\n";
