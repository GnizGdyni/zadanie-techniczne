<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Application\CancelReservation;
use App\Application\CreateReservation;
use App\Domain\Exception\DomainException;
use App\Http\JsonResponseFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class ReservationController
{
    public function __construct(
        private readonly CreateReservation $createReservation,
        private readonly CancelReservation $cancelReservation,
        private readonly JsonResponseFactory $responses
    ) {
    }

    public function create(ServerRequestInterface $request): ResponseInterface
    {
        $body = $request->getParsedBody();
        if (!is_array($body)) {
            $raw = (string) $request->getBody();
            if ($raw !== '') {
                try {
                    $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    throw new DomainException('validation_failed', 'Invalid JSON body.');
                }
                if (!is_array($decoded)) {
                    throw new DomainException('validation_failed', 'JSON body must be an object.');
                }
                $body = $decoded;
            } else {
                throw new DomainException('validation_failed', 'JSON body is required.');
            }
        }

        $created = $this->createReservation->handle($body);
        return $this->responses->json($created, 201);
    }

    public function delete(string $id): ResponseInterface
    {
        $this->cancelReservation->handle($id);
        return $this->responses->empty(204);
    }
}
