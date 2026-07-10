<?php

namespace Database\Factories;

use App\Models\AttendanceSession;
use App\Models\Group;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceSession>
 */
class AttendanceSessionFactory extends Factory
{
    protected $model = AttendanceSession::class;

    public function definition(): array
    {
        $teacher = Teacher::factory()->create();

        return [
            'group_id' => Group::factory()->create(['teacher_id' => $teacher->id])->id,
            'teacher_id' => $teacher->id,
            'meeting_date' => fake()->dateTimeBetween('-1 month', '+1 week')->format('Y-m-d'),
            'topic' => fake()->sentence(3),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
