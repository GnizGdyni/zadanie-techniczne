<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Port\OfficeRepository;
use App\Domain\Office;
use PDO;

final class PdoOfficeRepository implements OfficeRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function all(): array
    {
        $rows = $this->pdo->query('SELECT * FROM offices ORDER BY name')->fetchAll();
        return array_map([$this, 'map'], $rows);
    }

    public function findById(string $id): ?Office
    {
        $stmt = $this->pdo->prepare('SELECT * FROM offices WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->map($row) : null;
    }

    /** @param array<string, mixed> $row */
    private function map(array $row): Office
    {
        return new Office(
            (string) $row['id'],
            (string) $row['name'],
            (string) $row['timezone'],
            substr((string) $row['opens_at'], 0, 5),
            substr((string) $row['closes_at'], 0, 5),
            (int) $row['cancellation_notice_hours'],
            (int) $row['slot_granularity_minutes']
        );
    }
}
