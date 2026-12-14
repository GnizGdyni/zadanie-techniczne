<?php

declare(strict_types=1);

use App\Http\Controller\AvailabilityController;
use App\Http\Controller\CatalogController;
use App\Http\Controller\HealthController;
use App\Http\Controller\ReservationController;
use Slim\App;

return static function (App $app): void {
    $app->get('/health', HealthController::class);
    $app->get('/offices', [CatalogController::class, 'offices']);
    $app->get('/rooms', [CatalogController::class, 'rooms']);
    $app->post('/reservations', [ReservationController::class, 'create']);
    $app->delete('/reservations/{id}', [ReservationController::class, 'delete']);
    $app->get('/rooms/{id}/availability', AvailabilityController::class);
};
