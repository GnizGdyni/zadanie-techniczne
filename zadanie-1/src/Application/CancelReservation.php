<?php

declare(strict_types=1);

namespace App\Application;

use App\Application\Port\Clock;
use App\Application\Port\OfficeRepository;
use App\Application\Port\ReservationRepository;
use App\Application\Port\RoomRepository;
use App\Domain\CancellationPolicy;
use App\Domain\Exception\NotFoundException;

final class CancelReservation
{
    public function __construct(
        private readonly ReservationRepository $reservations,
        private readonly RoomRepository $rooms,
        private readonly OfficeRepository $offices,
        private readonly Clock $clock
    ) {
    }

    public function handle(string $reservationId): void
    {
        $reservation = $this->reservations->findById($reservationId);
        if ($reservation === null) {
            throw NotFoundException::reservation($reservationId);
        }

        $room = $this->rooms->findById($reservation->roomId);
        if ($room === null) {
            throw NotFoundException::reservation($reservationId);
        }

        $office = $this->offices->findById($room->officeId);
        if ($office === null) {
            throw NotFoundException::reservation($reservationId);
        }

        (new CancellationPolicy())->assertCancellable(
            $reservation->startsAt,
            $this->clock->now(),
            $office->cancellationNoticeHours
        );

        $this->reservations->delete($reservationId);
    }
}
