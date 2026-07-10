<?php

namespace Database\Factories;

use App\Enums\LearningDay;
use App\Enums\ProgramCode;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\Program;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Group>
 */
class GroupFactory extends Factory
{
    protected $model = Group::class;

    public function definition(): array
    {
        $startHour = fake()->numberBetween(5, 20);

        return [
            'program_id' => Program::query()->firstOrCreate(
                ['code' => ProgramCode::Halaqoh->value],
                [
                    'name' => ProgramCode::Halaqoh->label(),
                    'description' => 'Program halaqoh SIMAQ V1.',
                    'status' => UserStatus::Active->value,
                ],
            )->id,
            'teacher_id' => Teacher::factory(),
            'name' => 'Halaqoh '.fake()->unique()->word(),
            'location' => fake()->optional()->city(),
            'day' => fake()->randomElement(array_column(LearningDay::cases(), 'value')),
            'start_time' => sprintf('%02d:00', $startHour),
            'end_time' => sprintf('%02d:30', min($startHour + 1, 23)),
            'status' => UserStatus::Active->value,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Inactive->value,
        ]);
    }
}
