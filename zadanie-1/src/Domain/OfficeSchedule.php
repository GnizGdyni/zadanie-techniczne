<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Exception\DomainException;
use DateTimeImmutable;

final class OfficeSchedule
{
    public function __construct(private readonly Office $office)
    {
    }

    public function assertBookable(TimeRange $range): void
    {
        $tz = $this->office->timeZone();
        $localStart = $range->start->setTimezone($tz);
        $localEnd = $range->end->setTimezone($tz);

        if ($localStart->format('Y-m-d') !== $localEnd->format('Y-m-d')) {
            throw new DomainException(
                'multi_day_not_allowed',
                'Reservation must start and end on the same local calendar day for the office.'
            );
        }

        $granularity = $this->office->slotGranularityMinutes;
        if ($this->minutesOfDay($localStart) % $granularity !== 0
            || $this->minutesOfDay($localEnd) % $granularity !== 0
        ) {
            throw new DomainException(
                'invalid_slot_granularity',
                sprintf('Reservation boundaries must align to %d-minute slots.', $granularity),
                ['slot_granularity_minutes' => $granularity]
            );
        }

        $open = $this->localMoment($localStart, $this->office->opensAt);
        $close = $this->localMoment($localStart, $this->office->closesAt);

        if ($localStart < $open || $localEnd > $close) {
            throw new DomainException(
                'outside_hours',
                'Reservation must fit within office working hours.',
                [
                    'opens_at' => $this->office->opensAt,
                    'closes_at' => $this->office->closesAt,
                    'timezone' => $this->office->timezone,
                ]
            );
        }
    }

    /**
     * @param list<TimeRange> $busy
     * @return list<array{from: DateTimeImmutable, to: DateTimeImmutable}>
     */
    public function freeSlots(DateTimeImmutable $localDay, array $busy): array
    {
        $tz = $this->office->timeZone();
        $day = $localDay->setTimezone($tz)->setTime(0, 0);

        $cursor = $this->localMoment($day, $this->office->opensAt);
        $close = $this->localMoment($day, $this->office->closesAt);

        usort(
            $busy,
            static fn (TimeRange $a, TimeRange $b): int => $a->start <=> $b->start
        );

        $slots = [];
        foreach ($busy as $range) {
            $busyStart = $range->start->setTimezone($tz);
            $busyEnd = $range->end->setTimezone($tz);

            if ($busyEnd <= $cursor || $busyStart >= $close) {
                continue;
            }

            $clippedStart = $busyStart < $cursor ? $cursor : $busyStart;
            $clippedEnd = $busyEnd > $close ? $close : $busyEnd;

            if ($clippedStart > $cursor) {
                $slots[] = ['from' => $cursor, 'to' => $clippedStart];
            }

            if ($clippedEnd > $cursor) {
                $cursor = $clippedEnd;
            }
        }

        if ($cursor < $close) {
            $slots[] = ['from' => $cursor, 'to' => $close];
        }

        return $slots;
    }

    public function dayBoundsUtc(string $date): TimeRange
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new DomainException('invalid_date', 'date must be in YYYY-MM-DD format.', ['date' => $date]);
        }

        $tz = $this->office->timeZone();
        $startLocal = new DateTimeImmutable($date . ' 00:00:00', $tz);
        $endLocal = $startLocal->modify('+1 day');

        return new TimeRange(
            $startLocal->setTimezone(new \DateTimeZone('UTC')),
            $endLocal->setTimezone(new \DateTimeZone('UTC'))
        );
    }

    private function localMoment(DateTimeImmutable $dayLocal, string $time): DateTimeImmutable
    {
        return new DateTimeImmutable(
            $dayLocal->format('Y-m-d') . ' ' . $time,
            $this->office->timeZone()
        );
    }

    private function minutesOfDay(DateTimeImmutable $moment): int
    {
        return ((int) $moment->format('H')) * 60 + (int) $moment->format('i');
    }
}
