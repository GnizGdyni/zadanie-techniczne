<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Application\GetAvailability;
use App\Http\JsonResponseFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AvailabilityController
{
    public function __construct(
        private readonly GetAvailability $getAvailability,
        private readonly JsonResponseFactory $responses
    ) {
    }

    public function __invoke(ServerRequestInterface $request, string $id): ResponseInterface
    {
        $date = $request->getQueryParams()['date'] ?? null;
        $result = $this->getAvailability->handle($id, is_string($date) ? $date : null);
        return $this->responses->json($result);
    }
}
