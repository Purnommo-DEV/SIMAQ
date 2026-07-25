<?php

namespace Database\Factories;

use App\Enums\MemberGender;
use App\Enums\PublicRegistrationStatus;
use App\Models\Group;
use App\Models\PublicRegistration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublicRegistration>
 */
class PublicRegistrationFactory extends Factory
{
    protected $model = PublicRegistration::class;

    public function definition(): array
    {
        $name = fake()->name();

        return [
            'full_name' => $name,
            'username' => fake()->unique()->userName(),
            'gender' => fake()->randomElement(array_column(MemberGender::cases(), 'value')),
            'phone' => fake()->numerify('08##########'),
            'address' => fake()->optional()->address(),
            'birth_date' => fake()->optional()->dateTimeBetween('-60 years', '-12 years')?->format('Y-m-d'),
            'group_id' => Group::factory(),
            'notes' => fake()->optional()->sentence(),
            'status' => PublicRegistrationStatus::Pending->value,
        ];
    }
}
