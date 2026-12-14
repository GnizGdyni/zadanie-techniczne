<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Domain\Office;

interface OfficeRepository
{
    /** @return list<Office> */
    public function all(): array;

    public function findById(string $id): ?Office;
}
