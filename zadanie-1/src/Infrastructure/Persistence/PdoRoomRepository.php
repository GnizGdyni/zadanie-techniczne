<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Port\RoomRepository;
use App\Domain\Room;
use PDO;

final class PdoRoomRepository implements RoomRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findById(string $id): ?Room
    {
        $stmt = $this->pdo->prepare('SELECT * FROM rooms WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->map($row) : null;
    }

    public function lockById(string $id): ?Room
    {
        $stmt = $this->pdo->prepare('SELECT * FROM rooms WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->map($row) : null;
    }

    public function findByOfficeId(?string $officeId = null): array
    {
        if ($officeId === null) {
            $rows = $this->pdo->query('SELECT * FROM rooms ORDER BY name')->fetchAll();
        } else {
            $stmt = $this->pdo->prepare('SELECT * FROM rooms WHERE office_id = :office_id ORDER BY name');
            $stmt->execute(['office_id' => $officeId]);
            $rows = $stmt->fetchAll();
        }

        return array_map([$this, 'map'], $rows);
    }

    /** @param array<string, mixed> $row */
    private function map(array $row): Room
    {
        return new Room(
            (string) $row['id'],
            (string) $row['office_id'],
            (string) $row['name']
        );
    }
}
