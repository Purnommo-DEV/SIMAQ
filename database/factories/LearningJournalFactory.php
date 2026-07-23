<?php

namespace Database\Factories;

use App\Models\Group;
use App\Models\MemberProfile;
use App\Models\LearningJournal;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningJournal>
 */
class LearningJournalFactory extends Factory
{
    protected $model = LearningJournal::class;

    public function definition(): array
    {
        $teacher = Teacher::factory()->create();

        return [
            'participant_id' => MemberProfile::factory(),
            'group_id' => Group::factory()->create(['teacher_id' => $teacher->id])->id,
            'teacher_id' => $teacher->id,
            'journal_date' => fake()->dateTimeBetween('-1 month', '+1 week')->format('Y-m-d'),
            'topic' => fake()->sentence(3),
            'note' => fake()->paragraph(),
            'next_target' => fake()->optional()->sentence(),
        ];
    }
}
