<?php

declare(strict_types=1);

use App\Application\CancelReservation;
use App\Application\CreateReservation;
use App\Application\GetAvailability;
use App\Application\ListOffices;
use App\Application\ListRooms;
use App\Application\Port\Clock;
use App\Application\Port\OfficeRepository;
use App\Application\Port\ReservationRepository;
use App\Application\Port\RoomRepository;
use App\Application\Port\TransactionManager;
use App\Http\Controller\AvailabilityController;
use App\Http\Controller\CatalogController;
use App\Http\Controller\HealthController;
use App\Http\Controller\ReservationController;
use App\Http\HttpErrorHandler;
use App\Http\JsonResponseFactory;
use App\Infrastructure\Persistence\PdoOfficeRepository;
use App\Infrastructure\Persistence\PdoReservationRepository;
use App\Infrastructure\Persistence\PdoRoomRepository;
use App\Infrastructure\Persistence\PdoTransactionManager;
use App\Infrastructure\Time\SystemClock;
use DI\ContainerBuilder;
use function DI\autowire;
use function DI\get;

return static function (): \Psr\Container\ContainerInterface {
    $builder = new ContainerBuilder();
    $settings = require __DIR__ . '/settings.php';

    $builder->addDefinitions([
        'settings' => $settings,

        \PDO::class => static function () use ($settings): \PDO {
            $db = $settings['db'];
            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $db['host'], $db['port'], $db['name']);
            return new \PDO($dsn, $db['user'], $db['password'], [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            ]);
        },

        Clock::class => autowire(SystemClock::class),
        TransactionManager::class => autowire(PdoTransactionManager::class),
        OfficeRepository::class => autowire(PdoOfficeRepository::class),
        RoomRepository::class => autowire(PdoRoomRepository::class),
        ReservationRepository::class => autowire(PdoReservationRepository::class),

        JsonResponseFactory::class => autowire(JsonResponseFactory::class),
        HttpErrorHandler::class => autowire(HttpErrorHandler::class),
        CreateReservation::class => autowire(CreateReservation::class),
        GetAvailability::class => autowire(GetAvailability::class),
        CancelReservation::class => autowire(CancelReservation::class),
        ListOffices::class => autowire(ListOffices::class),
        ListRooms::class => autowire(ListRooms::class),

        HealthController::class => autowire(HealthController::class),
        ReservationController::class => autowire(ReservationController::class),
        AvailabilityController::class => autowire(AvailabilityController::class),
        CatalogController::class => autowire(CatalogController::class),
    ]);

    return $builder->build();
};
