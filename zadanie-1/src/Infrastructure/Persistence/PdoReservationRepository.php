<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Port\ReservationRepository;
use App\Domain\Reservation;
use App\Domain\TimeRange;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class PdoReservationRepository implements ReservationRepository
{
    private DateTimeZone $utc;

    public function __construct(private readonly PDO $pdo)
    {
        $this->utc = new DateTimeZone('UTC');
    }

    public function save(Reservation $reservation): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO reservations (id, room_id, starts_at, ends_at, email, title, created_at)
             VALUES (:id, :room_id, :starts_at, :ends_at, :email, :title, :created_at)'
        );
        $stmt->execute([
            'id' => $reservation->id,
            'room_id' => $reservation->roomId,
            'starts_at' => $reservation->startsAt->setTimezone($this->utc)->format('Y-m-d H:i:sP'),
            'ends_at' => $reservation->endsAt->setTimezone($this->utc)->format('Y-m-d H:i:sP'),
            'email' => $reservation->email,
            'title' => $reservation->title,
            'created_at' => $reservation->createdAt->setTimezone($this->utc)->format('Y-m-d H:i:sP'),
        ]);
    }

    public function findById(string $id): ?Reservation
    {
        $stmt = $this->pdo->prepare('SELECT * FROM reservations WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->map($row) : null;
    }

    public function delete(string $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM reservations WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function hasOverlap(string $roomId, TimeRange $range): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1
             FROM reservations
             WHERE room_id = :room_id
               AND starts_at < :ends_at
               AND ends_at > :starts_at
             LIMIT 1'
        );
        $stmt->execute([
            'room_id' => $roomId,
            'starts_at' => $range->start->setTimezone($this->utc)->format('Y-m-d H:i:sP'),
            'ends_at' => $range->end->setTimezone($this->utc)->format('Y-m-d H:i:sP'),
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function findForRoomBetween(string $roomId, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT *
             FROM reservations
             WHERE room_id = :room_id
               AND starts_at < :to
               AND ends_at > :from
             ORDER BY starts_at ASC'
        );
        $stmt->execute([
            'room_id' => $roomId,
            'from' => $from->setTimezone($this->utc)->format('Y-m-d H:i:sP'),
            'to' => $to->setTimezone($this->utc)->format('Y-m-d H:i:sP'),
        ]);

        return array_map([$this, 'map'], $stmt->fetchAll());
    }

    /** @param array<string, mixed> $row */
    private function map(array $row): Reservation
    {
        return new Reservation(
            (string) $row['id'],
            (string) $row['room_id'],
            (new DateTimeImmutable((string) $row['starts_at']))->setTimezone($this->utc),
            (new DateTimeImmutable((string) $row['ends_at']))->setTimezone($this->utc),
            (string) $row['email'],
            (string) $row['title'],
            (new DateTimeImmutable((string) $row['created_at']))->setTimezone($this->utc)
        );
    }
}
