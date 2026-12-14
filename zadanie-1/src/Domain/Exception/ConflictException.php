<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class ConflictException extends DomainException
{
    public static function overlap(): self
    {
        return new self('overlap', 'The room is already reserved for the requested time range.', [], 409);
    }

    public static function cancellationTooLate(int $noticeHours): self
    {
        return new self(
            'cancellation_too_late',
            sprintf('Reservation can be cancelled at most %d hours before start.', $noticeHours),
            ['cancellation_notice_hours' => $noticeHours],
            409
        );
    }
}
