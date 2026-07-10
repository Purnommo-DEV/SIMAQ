<?php

namespace Database\Factories;

use App\Enums\ParticipantGender;
use App\Enums\UserStatus;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Participant>
 */
class ParticipantFactory extends Factory
{
    protected $model = Participant::class;

    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'gender' => fake()->randomElement(array_column(ParticipantGender::cases(), 'value')),
            'phone' => fake()->optional()->phoneNumber(),
            'address' => fake()->optional()->address(),
            'joined_at' => fake()->dateTimeBetween('-2 years')->format('Y-m-d'),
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
