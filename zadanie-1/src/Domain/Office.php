<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Exception\DomainException;
use DateTimeZone;

final class Office
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $timezone,
        public readonly string $opensAt,
        public readonly string $closesAt,
        public readonly int $cancellationNoticeHours,
        public readonly int $slotGranularityMinutes
    ) {
        try {
            new DateTimeZone($timezone);
        } catch (\Exception) {
            throw new DomainException('invalid_timezone', 'Office timezone must be a valid IANA identifier.', [
                'timezone' => $timezone,
            ]);
        }
    }

    public function timeZone(): DateTimeZone
    {
        return new DateTimeZone($this->timezone);
    }
}
