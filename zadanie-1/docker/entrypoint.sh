#!/bin/sh
set -e

echo "Waiting for database..."
until php -r '
$dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", getenv("DB_HOST"), getenv("DB_PORT"), getenv("DB_NAME"));
try {
  new PDO($dsn, getenv("DB_USER"), getenv("DB_PASSWORD"));
  exit(0);
} catch (Throwable $e) {
  exit(1);
}
'; do
  sleep 1
done

echo "Running migrations and seed..."
php bin/migrate.php

echo "Starting HTTP server on :8080"
exec php -S 0.0.0.0:8080 -t public public/index.php
