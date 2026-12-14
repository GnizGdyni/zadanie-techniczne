<?php

declare(strict_types=1);

namespace App\Http;

use Psr\Http\Message\ResponseInterface;
use Slim\Psr7\Response;

final class JsonResponseFactory
{
    public function json(mixed $data, int $status = 200): ResponseInterface
    {
        $response = new Response($status);
        $payload = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $response->getBody()->write($payload);
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function empty(int $status = 204): ResponseInterface
    {
        return new Response($status);
    }
}
