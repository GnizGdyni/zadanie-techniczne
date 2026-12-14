<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Exception\DomainException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpException;
use Slim\Interfaces\ErrorHandlerInterface;
use Throwable;

final class HttpErrorHandler implements ErrorHandlerInterface
{
    public function __construct(private readonly JsonResponseFactory $responses)
    {
    }

    public function __invoke(
        ServerRequestInterface $request,
        Throwable $exception,
        bool $displayErrorDetails,
        bool $logErrors,
        bool $logErrorDetails
    ): ResponseInterface {
        if ($exception instanceof DomainException) {
            return $this->responses->json([
                'error' => $exception->errorCode,
                'message' => $exception->getMessage(),
                'details' => $exception->details,
            ], $exception->httpStatus);
        }

        if ($exception instanceof HttpException) {
            $status = $exception->getCode();
            if ($status < 400 || $status > 599) {
                $status = 500;
            }
            return $this->responses->json([
                'error' => 'http_error',
                'message' => $exception->getMessage(),
                'details' => [],
            ], $status);
        }

        $details = [];
        if ($displayErrorDetails) {
            $details = [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ];
        }

        return $this->responses->json([
            'error' => 'internal_error',
            'message' => 'Unexpected server error.',
            'details' => $details,
        ], 500);
    }
}
