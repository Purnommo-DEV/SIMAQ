<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceDetail;
use App\Models\AttendanceSession;
use App\Models\MemberProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceDetail>
 */
class AttendanceDetailFactory extends Factory
{
    protected $model = AttendanceDetail::class;

    public function definition(): array
    {
        return [
            'attendance_session_id' => AttendanceSession::factory(),
            'participant_id' => MemberProfile::factory(),
            'status' => fake()->randomElement(array_column(AttendanceStatus::cases(), 'value')),
            'remark' => fake()->optional()->sentence(),
        ];
    }
}
