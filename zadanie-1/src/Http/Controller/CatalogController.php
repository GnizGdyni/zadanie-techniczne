<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Application\ListOffices;
use App\Application\ListRooms;
use App\Http\JsonResponseFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class CatalogController
{
    public function __construct(
        private readonly ListOffices $listOffices,
        private readonly ListRooms $listRooms,
        private readonly JsonResponseFactory $responses
    ) {
    }

    public function offices(): ResponseInterface
    {
        return $this->responses->json(['data' => $this->listOffices->handle()]);
    }

    public function rooms(ServerRequestInterface $request): ResponseInterface
    {
        $officeId = $request->getQueryParams()['office_id'] ?? null;
        return $this->responses->json([
            'data' => $this->listRooms->handle(is_string($officeId) ? $officeId : null),
        ]);
    }
}
