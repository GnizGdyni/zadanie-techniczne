<?php

declare(strict_types=1);

namespace App\Application;

use App\Application\Port\Clock;
use App\Application\Port\OfficeRepository;
use App\Application\Port\ReservationRepository;
use App\Application\Port\RoomRepository;
use App\Application\Port\TransactionManager;
use App\Domain\Exception\ConflictException;
use App\Domain\Exception\DomainException;
use App\Domain\Exception\NotFoundException;
use App\Domain\OfficeSchedule;
use App\Domain\Reservation;
use App\Domain\TimeRange;
use DateTimeImmutable;
use DateTimeZone;

final class CreateReservation
{
    public function __construct(
        private readonly RoomRepository $rooms,
        private readonly OfficeRepository $offices,
        private readonly ReservationRepository $reservations,
        private readonly TransactionManager $transactions,
        private readonly Clock $clock
    ) {
    }

    /**
     * @param array{room_id?: mixed, starts_at?: mixed, ends_at?: mixed, email?: mixed, title?: mixed} $input
     * @return array<string, mixed>
     */
    public function handle(array $input): array
    {
        $roomId = trim((string) ($input['room_id'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        $title = trim((string) ($input['title'] ?? ''));

        if ($roomId === '' || $email === '' || $title === '') {
            throw new DomainException('validation_failed', 'room_id, email and title are required.', [
                'required' => ['room_id', 'starts_at', 'ends_at', 'email', 'title'],
            ]);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('validation_failed', 'Invalid email.', ['email' => ['Invalid email']]);
        }

        if (strlen($title) > 255) {
            throw new DomainException('validation_failed', 'title is too long.', ['title' => ['Max length is 255']]);
        }

        $startsAt = $this->parseDateTime($input['starts_at'] ?? null, 'starts_at');
        $endsAt = $this->parseDateTime($input['ends_at'] ?? null, 'ends_at');
        $range = new TimeRange($startsAt, $endsAt);

        if ($endsAt <= $this->clock->now()) {
            throw new DomainException('validation_failed', 'Reservation must end in the future.');
        }

        return $this->transactions->transactional(function () use ($roomId, $range, $email, $title, $startsAt, $endsAt) {
            $room = $this->rooms->lockById($roomId);
            if ($room === null) {
                throw NotFoundException::room($roomId);
            }

            $office = $this->offices->findById($room->officeId);
            if ($office === null) {
                throw NotFoundException::room($roomId);
            }

            (new OfficeSchedule($office))->assertBookable($range);

            if ($this->reservations->hasOverlap($roomId, $range)) {
                throw ConflictException::overlap();
            }

            $reservation = new Reservation(
                $this->newId(),
                $roomId,
                $startsAt->setTimezone(new DateTimeZone('UTC')),
                $endsAt->setTimezone(new DateTimeZone('UTC')),
                $email,
                $title,
                $this->clock->now()
            );

            $this->reservations->save($reservation);

            return $this->serialize($reservation, $office->timezone);
        });
    }

    private function parseDateTime(mixed $value, string $field): DateTimeImmutable
    {
        if (!is_string($value) || trim($value) === '') {
            throw new DomainException('validation_failed', sprintf('%s is required.', $field), [
                $field => ['Required ISO-8601 datetime with timezone'],
            ]);
        }

        $value = trim($value);

        // Reject naive datetimes — PHP would otherwise apply the server default TZ.
        if (!preg_match('/(Z|[+-]\d{2}:?\d{2})$/', $value)) {
            throw new DomainException(
                'validation_failed',
                sprintf('%s must include a timezone offset (e.g. Z or +02:00).', $field),
                [$field => ['Timezone required (Z or ±HH:MM)']]
            );
        }

        try {
            return new DateTimeImmutable($value);
        } catch (\Exception) {
            throw new DomainException('validation_failed', sprintf('%s must be a valid ISO-8601 datetime.', $field), [
                $field => ['Invalid datetime'],
            ]);
        }
    }

    private function newId(): string
    {
        // Avoid Ramsey dependency: UUID v4 via random_bytes
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /** @return array<string, mixed> */
    private function serialize(Reservation $reservation, string $officeTimezone): array
    {
        $tz = new DateTimeZone($officeTimezone);
        return [
            'id' => $reservation->id,
            'room_id' => $reservation->roomId,
            'starts_at' => $reservation->startsAt->setTimezone($tz)->format(DATE_ATOM),
            'ends_at' => $reservation->endsAt->setTimezone($tz)->format(DATE_ATOM),
            'email' => $reservation->email,
            'title' => $reservation->title,
            'created_at' => $reservation->createdAt->setTimezone(new DateTimeZone('UTC'))->format(DATE_ATOM),
        ];
    }
}
