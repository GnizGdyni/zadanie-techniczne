<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Exception\ConflictException;
use DateTimeImmutable;

final class CancellationPolicy
{
    public function assertCancellable(
        DateTimeImmutable $startsAt,
        DateTimeImmutable $now,
        int $noticeHours
    ): void {
        $deadline = $startsAt->modify(sprintf('-%d hours', $noticeHours));
        if ($now > $deadline) {
            throw ConflictException::cancellationTooLate($noticeHours);
        }
    }
}
