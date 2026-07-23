<?php

namespace Database\Factories;

use App\Enums\MemberGender;
use App\Enums\UserStatus;
use App\Models\MemberProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberProfile>
 */
class MemberProfileFactory extends Factory
{
    protected $model = MemberProfile::class;

    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'gender' => fake()->randomElement(array_column(MemberGender::cases(), 'value')),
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
