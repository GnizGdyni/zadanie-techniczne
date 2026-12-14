<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

final class Reservation
{
    public function __construct(
        public readonly string $id,
        public readonly string $roomId,
        public readonly DateTimeImmutable $startsAt,
        public readonly DateTimeImmutable $endsAt,
        public readonly string $email,
        public readonly string $title,
        public readonly DateTimeImmutable $createdAt
    ) {
    }

    public function timeRange(): TimeRange
    {
        return new TimeRange($this->startsAt, $this->endsAt);
    }
}
