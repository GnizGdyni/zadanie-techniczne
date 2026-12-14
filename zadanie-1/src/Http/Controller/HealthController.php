<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Http\JsonResponseFactory;
use Psr\Http\Message\ResponseInterface;

final class HealthController
{
    public function __construct(private readonly JsonResponseFactory $responses)
    {
    }

    public function __invoke(): ResponseInterface
    {
        return $this->responses->json(['status' => 'ok']);
    }
}
