<?php

declare(strict_types=1);

namespace App\Application;

use App\Application\Port\OfficeRepository;

final class ListOffices
{
    public function __construct(private readonly OfficeRepository $offices)
    {
    }

    /** @return list<array<string, mixed>> */
    public function handle(): array
    {
        $result = [];
        foreach ($this->offices->all() as $office) {
            $result[] = [
                'id' => $office->id,
                'name' => $office->name,
                'timezone' => $office->timezone,
                'opens_at' => $office->opensAt,
                'closes_at' => $office->closesAt,
                'cancellation_notice_hours' => $office->cancellationNoticeHours,
                'slot_granularity_minutes' => $office->slotGranularityMinutes,
            ];
        }
        return $result;
    }
}
