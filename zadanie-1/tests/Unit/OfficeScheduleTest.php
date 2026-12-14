<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Exception\DomainException;
use App\Domain\Office;
use App\Domain\OfficeSchedule;
use App\Domain\TimeRange;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class OfficeScheduleTest extends TestCase
{
    public function testRejectsOutsideHoursInOfficeTimezone(): void
    {
        $office = $this->office('Europe/Warsaw');
        $schedule = new OfficeSchedule($office);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/working hours/');

        $schedule->assertBookable(new TimeRange(
            new DateTimeImmutable('2026-06-15T06:00:00+02:00'),
            new DateTimeImmutable('2026-06-15T07:00:00+02:00')
        ));
    }

    public function testAcceptsBookingInsideLondonHours(): void
    {
        $office = $this->office('Europe/London');
        $schedule = new OfficeSchedule($office);

        $schedule->assertBookable(new TimeRange(
            new DateTimeImmutable('2026-06-15T08:00:00+01:00'),
            new DateTimeImmutable('2026-06-15T09:30:00+01:00')
        ));

        $this->addToAssertionCount(1);
    }

    public function testNewYorkOfficeWorksWithoutCodeChanges(): void
    {
        $office = new Office(
            'nyc',
            'New York',
            'America/New_York',
            '08:00',
            '18:00',
            24,
            1
        );
        $schedule = new OfficeSchedule($office);

        $schedule->assertBookable(new TimeRange(
            new DateTimeImmutable('2026-06-15T08:00:00-04:00'),
            new DateTimeImmutable('2026-06-15T10:00:00-04:00')
        ));

        $localDay = new DateTimeImmutable('2026-06-15 00:00:00', new DateTimeZone('America/New_York'));
        $slots = $schedule->freeSlots($localDay, []);

        self::assertCount(1, $slots);
        self::assertSame('08:00', $slots[0]['from']->format('H:i'));
        self::assertSame('18:00', $slots[0]['to']->format('H:i'));
    }

    public function testFreeSlotsSubtractBusyRanges(): void
    {
        $office = $this->office('Europe/Warsaw');
        $schedule = new OfficeSchedule($office);
        $localDay = new DateTimeImmutable('2026-06-15 00:00:00', new DateTimeZone('Europe/Warsaw'));

        $busy = [
            new TimeRange(
                new DateTimeImmutable('2026-06-15T09:00:00+02:00'),
                new DateTimeImmutable('2026-06-15T10:00:00+02:00')
            ),
        ];

        $slots = $schedule->freeSlots($localDay, $busy);
        self::assertCount(2, $slots);
        self::assertSame('08:00', $slots[0]['from']->format('H:i'));
        self::assertSame('09:00', $slots[0]['to']->format('H:i'));
        self::assertSame('10:00', $slots[1]['from']->format('H:i'));
        self::assertSame('18:00', $slots[1]['to']->format('H:i'));
    }

    public function testRejectsMultiDayBooking(): void
    {
        $schedule = new OfficeSchedule($this->office('Europe/Warsaw'));

        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/same local calendar day/');

        $schedule->assertBookable(new TimeRange(
            new DateTimeImmutable('2026-06-15T17:00:00+02:00'),
            new DateTimeImmutable('2026-06-16T09:00:00+02:00')
        ));
    }

    public function testAcceptsFullWorkingDay(): void
    {
        $schedule = new OfficeSchedule($this->office('Europe/Warsaw'));

        $schedule->assertBookable(new TimeRange(
            new DateTimeImmutable('2026-06-15T08:00:00+02:00'),
            new DateTimeImmutable('2026-06-15T18:00:00+02:00')
        ));

        $this->addToAssertionCount(1);
    }

    public function testRejectsEndingOneMinuteAfterClose(): void
    {
        $schedule = new OfficeSchedule($this->office('Europe/Warsaw'));

        $this->expectException(DomainException::class);
        $schedule->assertBookable(new TimeRange(
            new DateTimeImmutable('2026-06-15T17:00:00+02:00'),
            new DateTimeImmutable('2026-06-15T18:01:00+02:00')
        ));
    }

    public function testRejectsMisalignedGranularity(): void
    {
        $office = new Office('o1', 'Test', 'Europe/Warsaw', '08:00', '18:00', 24, 15);
        $schedule = new OfficeSchedule($office);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/15-minute/');

        $schedule->assertBookable(new TimeRange(
            new DateTimeImmutable('2026-06-15T09:07:00+02:00'),
            new DateTimeImmutable('2026-06-15T10:00:00+02:00')
        ));
    }

    public function testFreeSlotsWhenBusyCoversWholeDay(): void
    {
        $schedule = new OfficeSchedule($this->office('Europe/Warsaw'));
        $localDay = new DateTimeImmutable('2026-06-15 00:00:00', new DateTimeZone('Europe/Warsaw'));

        $busy = [
            new TimeRange(
                new DateTimeImmutable('2026-06-15T08:00:00+02:00'),
                new DateTimeImmutable('2026-06-15T18:00:00+02:00')
            ),
        ];

        self::assertSame([], $schedule->freeSlots($localDay, $busy));
    }

    public function testFreeSlotsWithAdjacentBusyBlocks(): void
    {
        $schedule = new OfficeSchedule($this->office('Europe/Warsaw'));
        $localDay = new DateTimeImmutable('2026-06-15 00:00:00', new DateTimeZone('Europe/Warsaw'));

        $busy = [
            new TimeRange(
                new DateTimeImmutable('2026-06-15T09:00:00+02:00'),
                new DateTimeImmutable('2026-06-15T10:00:00+02:00')
            ),
            new TimeRange(
                new DateTimeImmutable('2026-06-15T10:00:00+02:00'),
                new DateTimeImmutable('2026-06-15T11:00:00+02:00')
            ),
        ];

        $slots = $schedule->freeSlots($localDay, $busy);
        self::assertCount(2, $slots);
        self::assertSame('08:00', $slots[0]['from']->format('H:i'));
        self::assertSame('09:00', $slots[0]['to']->format('H:i'));
        self::assertSame('11:00', $slots[1]['from']->format('H:i'));
        self::assertSame('18:00', $slots[1]['to']->format('H:i'));
    }

    public function testDayBoundsRejectsInvalidDate(): void
    {
        $schedule = new OfficeSchedule($this->office('Europe/Warsaw'));

        $this->expectException(DomainException::class);
        $schedule->dayBoundsUtc('15-06-2026');
    }

    private function office(string $timezone): Office
    {
        return new Office('o1', 'Test', $timezone, '08:00', '18:00', 24, 1);
    }
}
