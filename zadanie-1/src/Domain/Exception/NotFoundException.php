<?php

declare(strict_types=1);

namespace App\Domain\Exception;

final class NotFoundException extends DomainException
{
    public static function room(string $id): self
    {
        return new self('room_not_found', 'Room not found.', ['room_id' => $id], 404);
    }

    public static function reservation(string $id): self
    {
        return new self('reservation_not_found', 'Reservation not found.', ['reservation_id' => $id], 404);
    }
}
