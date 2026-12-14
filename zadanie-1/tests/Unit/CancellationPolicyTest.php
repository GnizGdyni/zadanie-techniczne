<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\CancellationPolicy;
use App\Domain\Exception\ConflictException;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class CancellationPolicyTest extends TestCase
{
    public function testAllowsCancellationBeforeNoticeWindow(): void
    {
        $policy = new CancellationPolicy();
        $starts = new DateTimeImmutable('2026-06-20T10:00:00Z');
        $now = new DateTimeImmutable('2026-06-18T10:00:00Z');

        $policy->assertCancellable($starts, $now, 24);
        $this->addToAssertionCount(1);
    }

    public function testRejectsCancellationInsideNoticeWindow(): void
    {
        $policy = new CancellationPolicy();
        $starts = new DateTimeImmutable('2026-06-20T10:00:00Z');
        $now = new DateTimeImmutable('2026-06-19T12:00:00Z');

        $this->expectException(ConflictException::class);
        $policy->assertCancellable($starts, $now, 24);
    }

    public function testAllowsCancellationExactlyAtDeadline(): void
    {
        $policy = new CancellationPolicy();
        $starts = new DateTimeImmutable('2026-06-20T10:00:00Z');
        $now = new DateTimeImmutable('2026-06-19T10:00:00Z'); // dokładnie 24h przed

        $policy->assertCancellable($starts, $now, 24);
        $this->addToAssertionCount(1);
    }

    public function testRejectsOneSecondAfterDeadline(): void
    {
        $policy = new CancellationPolicy();
        $starts = new DateTimeImmutable('2026-06-20T10:00:00Z');
        $now = new DateTimeImmutable('2026-06-19T10:00:01Z');

        $this->expectException(ConflictException::class);
        $policy->assertCancellable($starts, $now, 24);
    }

    public function testZeroNoticeAllowsUntilStart(): void
    {
        $policy = new CancellationPolicy();
        $starts = new DateTimeImmutable('2026-06-20T10:00:00Z');
        $now = new DateTimeImmutable('2026-06-20T09:59:59Z');

        $policy->assertCancellable($starts, $now, 0);
        $this->addToAssertionCount(1);
    }
}
