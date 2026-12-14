<?php

declare(strict_types=1);

namespace App\Application;

use App\Application\Port\OfficeRepository;
use App\Application\Port\ReservationRepository;
use App\Application\Port\RoomRepository;
use App\Domain\Exception\DomainException;
use App\Domain\Exception\NotFoundException;
use App\Domain\OfficeSchedule;

final class GetAvailability
{
    public function __construct(
        private readonly RoomRepository $rooms,
        private readonly OfficeRepository $offices,
        private readonly ReservationRepository $reservations
    ) {
    }

    /** @return array<string, mixed> */
    public function handle(string $roomId, ?string $date): array
    {
        if ($date === null || trim($date) === '') {
            throw new DomainException('validation_failed', 'Query parameter date is required.', [
                'date' => ['Required YYYY-MM-DD'],
            ]);
        }

        $room = $this->rooms->findById($roomId);
        if ($room === null) {
            throw NotFoundException::room($roomId);
        }

        $office = $this->offices->findById($room->officeId);
        if ($office === null) {
            throw NotFoundException::room($roomId);
        }

        $schedule = new OfficeSchedule($office);
        $dayBounds = $schedule->dayBoundsUtc($date);
        $busy = [];
        foreach ($this->reservations->findForRoomBetween($roomId, $dayBounds->start, $dayBounds->end) as $reservation) {
            $busy[] = $reservation->timeRange();
        }

        $localDay = new \DateTimeImmutable($date . ' 00:00:00', $office->timeZone());
        $slots = $schedule->freeSlots($localDay, $busy);

        return [
            'room_id' => $roomId,
            'date' => $date,
            'timezone' => $office->timezone,
            'slots' => array_map(
                static fn (array $slot): array => [
                    'from' => $slot['from']->format(DATE_ATOM),
                    'to' => $slot['to']->format(DATE_ATOM),
                ],
                $slots
            ),
        ];
    }
}
