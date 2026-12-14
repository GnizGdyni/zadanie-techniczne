<?php

declare(strict_types=1);

namespace App\Domain;

final class Room
{
    public function __construct(
        public readonly string $id,
        public readonly string $officeId,
        public readonly string $name
    ) {
    }
}
