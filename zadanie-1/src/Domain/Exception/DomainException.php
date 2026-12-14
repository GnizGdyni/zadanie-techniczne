<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use RuntimeException;

class DomainException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly array $details = [],
        public readonly int $httpStatus = 422
    ) {
        parent::__construct($message);
    }
}
