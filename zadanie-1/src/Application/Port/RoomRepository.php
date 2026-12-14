<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Domain\Room;

interface RoomRepository
{
    public function findById(string $id): ?Room;

    public function lockById(string $id): ?Room;

    /** @return list<Room> */
    public function findByOfficeId(?string $officeId = null): array;
}
