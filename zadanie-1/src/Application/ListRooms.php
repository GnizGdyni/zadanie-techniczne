<?php

declare(strict_types=1);

namespace App\Application;

use App\Application\Port\RoomRepository;

final class ListRooms
{
    public function __construct(private readonly RoomRepository $rooms)
    {
    }

    /** @return list<array<string, mixed>> */
    public function handle(?string $officeId = null): array
    {
        $result = [];
        foreach ($this->rooms->findByOfficeId($officeId) as $room) {
            $result[] = [
                'id' => $room->id,
                'office_id' => $room->officeId,
                'name' => $room->name,
            ];
        }
        return $result;
    }
}
