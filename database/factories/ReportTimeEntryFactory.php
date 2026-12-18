<?php

namespace Database\Factories;

use App\Enums\TimeEntryType;
use App\Models\Report;
use App\Models\ReportTimeEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportTimeEntry>
 */
class ReportTimeEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'report_id' => Report::factory(),
            'type' => TimeEntryType::OnSiteWork,
            'started_at' => '2027-03-10 09:00',
            'ended_at' => '2027-03-10 11:00',
            'vehicle_id' => null,
            'is_driver' => null,
        ];
    }

    public function between(string $startedAt, ?string $endedAt): static
    {
        return $this->state(fn () => ['started_at' => $startedAt, 'ended_at' => $endedAt]);
    }
}
