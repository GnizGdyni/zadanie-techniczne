<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Domain\Reservation;
use App\Domain\TimeRange;
use DateTimeImmutable;

interface ReservationRepository
{
    public function save(Reservation $reservation): void;

    public function findById(string $id): ?Reservation;

    public function delete(string $id): void;

    public function hasOverlap(string $roomId, TimeRange $range): bool;

    /**
     * @return list<Reservation>
     */
    public function findForRoomBetween(string $roomId, DateTimeImmutable $from, DateTimeImmutable $to): array;
}
