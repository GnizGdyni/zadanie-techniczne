<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Exception\DomainException;
use App\Domain\TimeRange;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class TimeRangeTest extends TestCase
{
    public function testAdjacentRangesDoNotOverlap(): void
    {
        $a = new TimeRange(new DateTimeImmutable('2026-06-15T09:00:00Z'), new DateTimeImmutable('2026-06-15T10:00:00Z'));
        $b = new TimeRange(new DateTimeImmutable('2026-06-15T10:00:00Z'), new DateTimeImmutable('2026-06-15T11:00:00Z'));

        self::assertFalse($a->overlaps($b));
        self::assertFalse($b->overlaps($a));
    }

    public function testOverlappingRanges(): void
    {
        $a = new TimeRange(new DateTimeImmutable('2026-06-15T09:00:00Z'), new DateTimeImmutable('2026-06-15T10:30:00Z'));
        $b = new TimeRange(new DateTimeImmutable('2026-06-15T10:00:00Z'), new DateTimeImmutable('2026-06-15T11:00:00Z'));

        self::assertTrue($a->overlaps($b));
    }

    public function testInvalidRangeThrows(): void
    {
        $this->expectException(DomainException::class);
        new TimeRange(new DateTimeImmutable('2026-06-15T10:00:00Z'), new DateTimeImmutable('2026-06-15T09:00:00Z'));
    }

    public function testZeroLengthRangeThrows(): void
    {
        $this->expectException(DomainException::class);
        $moment = new DateTimeImmutable('2026-06-15T10:00:00Z');
        new TimeRange($moment, $moment);
    }

    public function testContainedRangeOverlaps(): void
    {
        $outer = new TimeRange(
            new DateTimeImmutable('2026-06-15T09:00:00Z'),
            new DateTimeImmutable('2026-06-15T12:00:00Z')
        );
        $inner = new TimeRange(
            new DateTimeImmutable('2026-06-15T10:00:00Z'),
            new DateTimeImmutable('2026-06-15T11:00:00Z')
        );

        self::assertTrue($outer->overlaps($inner));
        self::assertTrue($inner->overlaps($outer));
    }

    public function testSameRangeOverlapsItself(): void
    {
        $a = new TimeRange(
            new DateTimeImmutable('2026-06-15T09:00:00Z'),
            new DateTimeImmutable('2026-06-15T10:00:00Z')
        );
        $b = new TimeRange(
            new DateTimeImmutable('2026-06-15T09:00:00Z'),
            new DateTimeImmutable('2026-06-15T10:00:00Z')
        );

        self::assertTrue($a->overlaps($b));
    }
}
