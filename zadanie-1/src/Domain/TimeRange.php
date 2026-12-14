<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Exception\DomainException;
use DateTimeImmutable;

/**
 * Half-open time range [start, end).
 */
final class TimeRange
{
    public function __construct(
        public readonly DateTimeImmutable $start,
        public readonly DateTimeImmutable $end
    ) {
        if ($start >= $end) {
            throw new DomainException('invalid_range', 'starts_at must be before ends_at.');
        }
    }

    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $this->end > $other->start;
    }
}
