<?php

declare(strict_types=1);

namespace Tests\Integration;

use PDO;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;

final class HttpApiTest extends TestCase
{
    private const ROOM_GDANSK = 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaa1';

    private PDO $pdo;
    /** @var App<\Psr\Container\ContainerInterface> */
    private App $app;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_pgsql')) {
            self::markTestSkipped('pdo_pgsql required');
        }

        $this->pdo = new PDO(
            sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                getenv('DB_HOST') ?: 'db',
                getenv('DB_PORT') ?: '5432',
                getenv('DB_NAME') ?: 'reservations'
            ),
            getenv('DB_USER') ?: 'app',
            getenv('DB_PASSWORD') ?: 'app',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );

        $this->pdo->exec('TRUNCATE reservations');
        $this->app = (require dirname(__DIR__, 2) . '/config/app.php')();
    }

    public function testHealth(): void
    {
        $response = $this->request('GET', '/health');
        self::assertSame(200, $response->getStatusCode());
    }

    public function testCreateAvailabilityAndCancelViaHttp(): void
    {
        $create = $this->request('POST', '/reservations', [
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-08-15T09:00:00+02:00',
            'ends_at' => '2027-08-15T10:00:00+02:00',
            'email' => 'http@example.com',
            'title' => 'HTTP smoke',
        ]);

        self::assertSame(201, $create->getStatusCode());
        $body = $this->json($create);
        self::assertArrayHasKey('id', $body);

        $availability = $this->request(
            'GET',
            '/rooms/' . self::ROOM_GDANSK . '/availability?date=2027-08-15'
        );
        self::assertSame(200, $availability->getStatusCode());
        $slots = $this->json($availability);
        self::assertSame(self::ROOM_GDANSK, $slots['room_id']);
        self::assertCount(2, $slots['slots']);

        $delete = $this->request('DELETE', '/reservations/' . $body['id']);
        self::assertSame(204, $delete->getStatusCode());
    }

    public function testRejectsDatetimeWithoutTimezone(): void
    {
        $response = $this->request('POST', '/reservations', [
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-08-15T09:00:00',
            'ends_at' => '2027-08-15T10:00:00+02:00',
            'email' => 'http@example.com',
            'title' => 'Naive time',
        ]);

        self::assertSame(422, $response->getStatusCode());
        $body = $this->json($response);
        self::assertSame('validation_failed', $body['error']);
    }

    public function testInvalidJsonReturns422(): void
    {
        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/reservations')
            ->withHeader('Content-Type', 'application/json')
            ->withBody((new StreamFactory())->createStream('{not-json'));

        $response = $this->app->handle($request);
        self::assertSame(422, $response->getStatusCode());
    }

    /** @param array<string, mixed>|null $json */
    private function request(string $method, string $path, ?array $json = null): ResponseInterface
    {
        $request = (new ServerRequestFactory())->createServerRequest($method, $path);

        if ($json !== null) {
            $payload = json_encode($json, JSON_THROW_ON_ERROR);
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody((new StreamFactory())->createStream($payload));
        }

        return $this->app->handle($request);
    }

    /** @return array<string, mixed> */
    private function json(ResponseInterface $response): array
    {
        $decoded = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        return $decoded;
    }
}
