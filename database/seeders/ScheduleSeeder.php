<?php

namespace Database\Seeders;

use App\Enums\ScheduleType;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\Schedule;
use Illuminate\Database\Seeder;

class ScheduleSeeder extends Seeder
{
    public function run(): void
    {
        Group::query()
            ->whereNull('deleted_at')
            ->each(function (Group $group) {
                Schedule::query()->firstOrCreate(
                    [
                        'group_id' => $group->id,
                        'schedule_type' => ScheduleType::Recurring->value,
                    ],
                    [
                        'meeting_days' => [$group->day?->value],
                        'meeting_time' => $this->timeRange($group->start_time, $group->end_time),
                        'start_time' => $this->formatTime($group->start_time),
                        'end_time' => $this->formatTime($group->end_time),
                        'location' => $group->location,
                        'status' => $group->status?->value ?? UserStatus::Active->value,
                    ],
                );
            });
    }

    private function timeRange(mixed $startTime, mixed $endTime): string
    {
        return $this->formatTime($startTime).' - '.$this->formatTime($endTime);
    }

    private function formatTime(mixed $time): string
    {
        if ($time instanceof \DateTimeInterface) {
            return $time->format('H:i');
        }

        return substr((string) $time, 0, 5);
    }
}
