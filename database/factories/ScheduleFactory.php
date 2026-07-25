<?php

namespace Database\Factories;

use App\Enums\LearningDay;
use App\Enums\ScheduleType;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    protected $model = Schedule::class;

    public function definition(): array
    {
        $startHour = fake()->numberBetween(5, 20);

        return [
            'group_id' => Group::factory(),
            'schedule_type' => ScheduleType::Occurrence->value,
            'source_schedule_id' => null,
            'schedule_date' => fake()->dateTimeBetween('-1 month', '+1 month')->format('Y-m-d'),
            'meeting_days' => null,
            'meeting_time' => null,
            'start_time' => sprintf('%02d:00', $startHour),
            'end_time' => sprintf('%02d:30', min($startHour + 1, 23)),
            'location' => fake()->optional()->city(),
            'topic' => fake()->optional()->sentence(3),
            'notes' => fake()->optional()->sentence(),
            'status' => UserStatus::Active->value,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Inactive->value,
        ]);
    }

    public function recurring(): static
    {
        return $this->state(fn (array $attributes) => [
            'schedule_type' => ScheduleType::Recurring->value,
            'source_schedule_id' => null,
            'schedule_date' => null,
            'meeting_days' => [
                LearningDay::Sunday->value,
                LearningDay::Tuesday->value,
            ],
            'meeting_time' => "Ba'da Maghrib",
        ]);
    }
}
