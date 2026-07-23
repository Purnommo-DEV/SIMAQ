<?php

namespace Database\Factories;

use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\MemberProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GroupMember>
 */
class GroupMemberFactory extends Factory
{
    protected $model = GroupMember::class;

    public function definition(): array
    {
        return [
            'participant_id' => MemberProfile::factory(),
            'group_id' => Group::factory(),
            'joined_at' => fake()->dateTimeBetween('-1 year')->format('Y-m-d'),
            'left_at' => null,
            'status' => UserStatus::Active->value,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'left_at' => fake()->dateTimeBetween($attributes['joined_at'] ?? '-6 months')->format('Y-m-d'),
            'status' => UserStatus::Inactive->value,
        ]);
    }
}
