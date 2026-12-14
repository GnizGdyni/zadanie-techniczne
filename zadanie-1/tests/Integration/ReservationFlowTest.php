<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\CancelReservation;
use App\Application\CreateReservation;
use App\Application\GetAvailability;
use App\Domain\Exception\ConflictException;
use App\Domain\Exception\DomainException;
use App\Domain\Exception\NotFoundException;
use App\Infrastructure\Persistence\PdoOfficeRepository;
use App\Infrastructure\Persistence\PdoReservationRepository;
use App\Infrastructure\Persistence\PdoRoomRepository;
use App\Infrastructure\Persistence\PdoTransactionManager;
use DateTimeImmutable;
use PDO;
use PHPUnit\Framework\TestCase;
use Tests\Support\FixedClock;

final class ReservationFlowTest extends TestCase
{
    private const ROOM_GDANSK = 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaa1';
    private const ROOM_GDANSK_2 = 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaa2';
    private const ROOM_LONDON = 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbb1';

    private PDO $pdo;
    private FixedClock $clock;
    private CreateReservation $create;
    private GetAvailability $availability;
    private CancelReservation $cancel;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_pgsql')) {
            self::markTestSkipped('pdo_pgsql required');
        }

        $host = getenv('DB_HOST') ?: 'db';
        $this->pdo = new PDO(
            sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                $host,
                getenv('DB_PORT') ?: '5432',
                getenv('DB_NAME') ?: 'reservations'
            ),
            getenv('DB_USER') ?: 'app',
            getenv('DB_PASSWORD') ?: 'app',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );

        $this->pdo->exec('TRUNCATE reservations');

        $this->clock = new FixedClock(new DateTimeImmutable('2027-01-01T08:00:00Z'));
        $rooms = new PdoRoomRepository($this->pdo);
        $offices = new PdoOfficeRepository($this->pdo);
        $reservations = new PdoReservationRepository($this->pdo);
        $tx = new PdoTransactionManager($this->pdo);

        $this->create = new CreateReservation($rooms, $offices, $reservations, $tx, $this->clock);
        $this->availability = new GetAvailability($rooms, $offices, $reservations);
        $this->cancel = new CancelReservation($reservations, $rooms, $offices, $this->clock);
    }

    public function testCreateAvailabilityAndOverlap(): void
    {
        $created = $this->create->handle([
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-06-15T09:00:00+02:00',
            'ends_at' => '2027-06-15T10:00:00+02:00',
            'email' => 'jan@example.com',
            'title' => 'Planning',
        ]);

        self::assertArrayHasKey('id', $created);

        $availability = $this->availability->handle(self::ROOM_GDANSK, '2027-06-15');
        self::assertCount(2, $availability['slots']);

        $this->expectException(ConflictException::class);
        $this->create->handle([
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-06-15T09:30:00+02:00',
            'ends_at' => '2027-06-15T10:30:00+02:00',
            'email' => 'ola@example.com',
            'title' => 'Conflict',
        ]);
    }

    public function testCancelTooLate(): void
    {
        $created = $this->create->handle([
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-06-15T11:00:00+02:00',
            'ends_at' => '2027-06-15T12:00:00+02:00',
            'email' => 'jan@example.com',
            'title' => 'Late cancel',
        ]);

        $this->clock->set(new DateTimeImmutable('2027-06-15T08:00:00+02:00'));

        $this->expectException(ConflictException::class);
        $this->cancel->handle($created['id']);
    }

    public function testEmptyDayHasSingleSlot(): void
    {
        $availability = $this->availability->handle(self::ROOM_GDANSK, '2027-07-01');
        self::assertCount(1, $availability['slots']);
        self::assertSame('08:00', (new DateTimeImmutable($availability['slots'][0]['from']))->format('H:i'));
        self::assertSame('18:00', (new DateTimeImmutable($availability['slots'][0]['to']))->format('H:i'));
    }

    public function testConcurrentCreatesAllowOnlyOneWinner(): void
    {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            getenv('DB_HOST') ?: 'db',
            getenv('DB_PORT') ?: '5432',
            getenv('DB_NAME') ?: 'reservations'
        );
        $user = getenv('DB_USER') ?: 'app';
        $pass = getenv('DB_PASSWORD') ?: 'app';

        $payload = json_encode([
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-06-16T13:00:00+02:00',
            'ends_at' => '2027-06-16T14:00:00+02:00',
            'email' => 'race@example.com',
            'title' => 'Race',
        ], JSON_THROW_ON_ERROR);

        $script = <<<'PHP'
        <?php
        require '/var/www/html/vendor/autoload.php';
        $pdo = new PDO(getenv('DSN'), getenv('DB_USER'), getenv('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $rooms = new App\Infrastructure\Persistence\PdoRoomRepository($pdo);
        $offices = new App\Infrastructure\Persistence\PdoOfficeRepository($pdo);
        $reservations = new App\Infrastructure\Persistence\PdoReservationRepository($pdo);
        $tx = new App\Infrastructure\Persistence\PdoTransactionManager($pdo);
        $clock = new Tests\Support\FixedClock(new DateTimeImmutable('2027-01-01T08:00:00Z'));
        $create = new App\Application\CreateReservation($rooms, $offices, $reservations, $tx, $clock);
        $input = json_decode(getenv('PAYLOAD'), true);
        try {
            $create->handle($input);
            echo "OK\n";
        } catch (App\Domain\Exception\ConflictException $e) {
            echo "CONFLICT\n";
        }
        PHP;

        $tmp = tempnam(sys_get_temp_dir(), 'race');
        file_put_contents($tmp, $script);

        $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $env = [
            'DSN' => $dsn,
            'DB_USER' => $user,
            'DB_PASSWORD' => $pass,
            'PAYLOAD' => $payload,
            'PATH' => getenv('PATH') ?: '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin',
        ];
        $p1 = proc_open(['php', $tmp], $descriptors, $pipes1, '/var/www/html', $env);
        $p2 = proc_open(['php', $tmp], $descriptors, $pipes2, '/var/www/html', $env);

        $o1 = trim((string) stream_get_contents($pipes1[1]));
        $o2 = trim((string) stream_get_contents($pipes2[1]));
        fclose($pipes1[1]);
        fclose($pipes1[2]);
        fclose($pipes2[1]);
        fclose($pipes2[2]);
        proc_close($p1);
        proc_close($p2);
        @unlink($tmp);

        $outputs = [$o1, $o2];
        self::assertContains('OK', $outputs);
        self::assertContains('CONFLICT', $outputs);

        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM reservations WHERE room_id = :room_id AND title = 'Race'"
        );
        $stmt->execute(['room_id' => self::ROOM_GDANSK]);
        self::assertSame(1, (int) $stmt->fetchColumn());
    }

    public function testValidationError(): void
    {
        $this->expectException(DomainException::class);
        $this->create->handle([
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-06-15T09:00:00+02:00',
            'ends_at' => '2027-06-15T10:00:00+02:00',
            'email' => 'not-an-email',
            'title' => 'Bad',
        ]);
    }

    public function testRejectsNaiveDatetimeWithoutTimezone(): void
    {
        $this->expectException(DomainException::class);
        $this->create->handle([
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-06-15T09:00:00',
            'ends_at' => '2027-06-15T10:00:00+02:00',
            'email' => 'jan@example.com',
            'title' => 'No TZ',
        ]);
    }

    public function testAdjacentBookingsAreAllowed(): void
    {
        $this->create->handle([
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-06-15T09:00:00+02:00',
            'ends_at' => '2027-06-15T10:00:00+02:00',
            'email' => 'a@example.com',
            'title' => 'First',
        ]);

        $second = $this->create->handle([
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-06-15T10:00:00+02:00',
            'ends_at' => '2027-06-15T11:00:00+02:00',
            'email' => 'b@example.com',
            'title' => 'Second',
        ]);

        self::assertArrayHasKey('id', $second);
        $availability = $this->availability->handle(self::ROOM_GDANSK, '2027-06-15');
        self::assertCount(2, $availability['slots']);
    }

    public function testSameSlotOnDifferentRoomsIsAllowed(): void
    {
        $this->create->handle([
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-06-15T09:00:00+02:00',
            'ends_at' => '2027-06-15T10:00:00+02:00',
            'email' => 'a@example.com',
            'title' => 'Gdansk',
        ]);

        $londonish = $this->create->handle([
            'room_id' => self::ROOM_GDANSK_2,
            'starts_at' => '2027-06-15T09:00:00+02:00',
            'ends_at' => '2027-06-15T10:00:00+02:00',
            'email' => 'b@example.com',
            'title' => 'Other room',
        ]);

        self::assertArrayHasKey('id', $londonish);
    }

    public function testRejectsOutsideOfficeHours(): void
    {
        $this->expectException(DomainException::class);
        $this->create->handle([
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-06-15T07:00:00+02:00',
            'ends_at' => '2027-06-15T08:00:00+02:00',
            'email' => 'jan@example.com',
            'title' => 'Too early',
        ]);
    }

    public function testRejectsMultiDayReservation(): void
    {
        $this->expectException(DomainException::class);
        $this->create->handle([
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-06-15T17:00:00+02:00',
            'ends_at' => '2027-06-16T09:00:00+02:00',
            'email' => 'jan@example.com',
            'title' => 'Overnight',
        ]);
    }

    public function testRejectsUnknownRoom(): void
    {
        $this->expectException(NotFoundException::class);
        $this->create->handle([
            'room_id' => '00000000-0000-0000-0000-000000000099',
            'starts_at' => '2027-06-15T09:00:00+02:00',
            'ends_at' => '2027-06-15T10:00:00+02:00',
            'email' => 'jan@example.com',
            'title' => 'Missing room',
        ]);
    }

    public function testRejectsEndedReservation(): void
    {
        $this->clock->set(new DateTimeImmutable('2027-06-15T12:00:00+02:00'));

        $this->expectException(DomainException::class);
        $this->create->handle([
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-06-15T09:00:00+02:00',
            'ends_at' => '2027-06-15T10:00:00+02:00',
            'email' => 'jan@example.com',
            'title' => 'In the past',
        ]);
    }

    public function testCancelSucceedsWhenEarlyEnough(): void
    {
        $created = $this->create->handle([
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-06-15T11:00:00+02:00',
            'ends_at' => '2027-06-15T12:00:00+02:00',
            'email' => 'jan@example.com',
            'title' => 'Cancellable',
        ]);

        $this->cancel->handle($created['id']);

        $availability = $this->availability->handle(self::ROOM_GDANSK, '2027-06-15');
        self::assertCount(1, $availability['slots']);
    }

    public function testCancelUnknownReservation(): void
    {
        $this->expectException(NotFoundException::class);
        $this->cancel->handle('00000000-0000-0000-0000-000000000099');
    }

    public function testLondonRoomUsesLocalHours(): void
    {
        $created = $this->create->handle([
            'room_id' => self::ROOM_LONDON,
            'starts_at' => '2027-06-15T08:00:00+01:00',
            'ends_at' => '2027-06-15T09:00:00+01:00',
            'email' => 'uk@example.com',
            'title' => 'London morning',
        ]);

        self::assertArrayHasKey('id', $created);
        self::assertStringContainsString('+01:00', $created['starts_at']);
    }

    public function testRejectsMissingRequiredFields(): void
    {
        $this->expectException(DomainException::class);
        $this->create->handle([
            'room_id' => self::ROOM_GDANSK,
            'starts_at' => '2027-06-15T09:00:00+02:00',
            'ends_at' => '2027-06-15T10:00:00+02:00',
            'email' => 'jan@example.com',
        ]);
    }
}
