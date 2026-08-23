<?php

namespace Tests\Feature\Dashboard;

use App\Enums\AttendanceStatus;
use App\Enums\LearningDay;
use App\Enums\RoleCode;
use App\Models\AttendanceDetail;
use App\Models\AttendanceSession;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\LearningJournal;
use App\Models\Schedule;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_global_stats_and_today_schedule(): void
    {
        Carbon::setTestNow('2026-07-04 08:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Dashboard']);
        $participant = $this->createMemberProfile(['full_name' => 'Ahmad Dashboard']);
        $group = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Dashboard',
        ]);

        GroupMember::factory()->create([
            'group_id' => $group->id,
            'participant_id' => $participant->id,
        ]);
        Schedule::factory()->create([
            'group_id' => $group->id,
            'schedule_date' => '2026-07-04',
            'start_time' => '08:00',
            'end_time' => '09:30',
            'topic' => 'Jadwal Dashboard',
        ]);
        $attendance = AttendanceSession::factory()->create([
            'group_id' => $group->id,
            'teacher_id' => $teacher->id,
            'meeting_date' => '2026-07-04',
            'topic' => 'Absensi Dashboard',
        ]);
        AttendanceDetail::factory()->create([
            'attendance_session_id' => $attendance->id,
            'participant_id' => $participant->id,
            'status' => AttendanceStatus::Present->value,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Guru Aktif')
            ->assertSee('User Aktif')
            ->assertSee('Halaqoh Aktif')
            ->assertSee('Pertemuan Hari Ini')
            ->assertSee('Jadwal Dashboard')
            ->assertSee('Absensi Dashboard')
            ->assertDontSee('Jadwal Hari Ini')
            ->assertDontSee('Catatan Belajar Saya')
            ->assertDontSee('Pengingat Shalat');
    }

    public function test_teacher_dashboard_is_scoped_to_own_halaqoh(): void
    {
        Carbon::setTestNow('2026-07-04 08:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Sendiri']);
        $otherTeacher = Teacher::factory()->create(['full_name' => 'Ustadz Lain']);
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $ownGroup = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'teacher_user_id' => $teacherUser->id,
            'name' => 'Halaqoh Sendiri',
        ]);
        $otherGroup = Group::factory()->create([
            'teacher_id' => $otherTeacher->id,
            'name' => 'Halaqoh Lain',
        ]);
        $participant = $this->createMemberProfile(['full_name' => 'Anggota Sendiri']);

        GroupMember::factory()->create([
            'group_id' => $ownGroup->id,
            'participant_id' => $participant->id,
            'joined_at' => '2026-07-01',
        ]);
        Schedule::factory()->create([
            'group_id' => $ownGroup->id,
            'schedule_date' => '2026-07-04',
            'topic' => 'Jadwal Sendiri',
        ]);
        Schedule::factory()->create([
            'group_id' => $otherGroup->id,
            'schedule_date' => '2026-07-04',
            'topic' => 'Jadwal Lain',
        ]);
        LearningJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $ownGroup->id,
            'teacher_id' => $teacher->id,
            'journal_date' => '2026-07-04',
            'topic' => 'Jurnal Sendiri',
        ]);

        $this->actingAs($teacherUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee("Assalamu'alaikum", false)
            ->assertSee('Sabtu, 04 Juli 2026')
            ->assertSee('Pertemuan Hari Ini')
            ->assertSee('Jadwal Sendiri')
            ->assertSee('1')
            ->assertDontSee('Progress Pertemuan')
            ->assertDontSee('Sudah Selesai')
            ->assertDontSee('Jadwal Hari Ini')
            ->assertDontSee('Catatan Belajar Saya')
            ->assertDontSee('Pengingat Shalat')
            ->assertDontSee('Jadwal Lain')
            ->assertDontSee('Halaqoh Diampu')
            ->assertDontSee('Jurnal Sendiri');
    }

    public function test_teacher_dashboard_uses_local_timezone_for_today_meeting(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-15 00:30:00', 'Asia/Jakarta'));
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        $teacherUser = User::factory()->forTeacher()->create();
        $group = Group::factory()->create([
            'teacher_id' => $teacherUser->teacher_id,
            'teacher_user_id' => $teacherUser->id,
            'name' => 'Halaqoh Tengah Malam',
        ]);

        Schedule::factory()->create([
            'group_id' => $group->id,
            'schedule_date' => '2026-07-15',
            'topic' => 'Pertemuan Zona Lokal',
        ]);

        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        $this->actingAs($teacherUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pertemuan Hari Ini')
            ->assertSee('Halaqoh Tengah Malam')
            ->assertSee('Pertemuan Zona Lokal');
    }

    public function test_dashboard_eager_loads_weekly_recurring_schedule_without_ambiguous_columns(): void
    {
        Carbon::setTestNow('2026-07-04 08:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $group = Group::factory()->create([
            'name' => 'Halaqoh Jadwal Mingguan',
        ]);

        Schedule::factory()->recurring()->create([
            'group_id' => $group->id,
            'meeting_days' => [LearningDay::Saturday->value],
            'meeting_time' => '08:00 - 09:30',
            'start_time' => '08:00',
            'end_time' => '09:30',
            'topic' => 'Materi Mingguan',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pertemuan Hari Ini')
            ->assertSee('Halaqoh Jadwal Mingguan')
            ->assertSee('Materi Mingguan');
    }

    public function test_teacher_dashboard_uses_the_matching_master_when_a_halaqoh_has_multiple_recurring_schedules(): void
    {
        Carbon::setTestNow('2026-07-04 08:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        $teacherUser = User::factory()->forTeacher()->create();
        $group = Group::factory()->create([
            'teacher_id' => $teacherUser->teacher_id,
            'teacher_user_id' => $teacherUser->id,
            'name' => 'Halaqoh Master Berganda',
        ]);

        Schedule::factory()->recurring()->create([
            'group_id' => $group->id,
            'meeting_days' => [LearningDay::Friday->value],
            'meeting_time' => '08:00',
            'topic' => 'Pertemuan Jumat',
        ]);
        Schedule::factory()->recurring()->create([
            'group_id' => $group->id,
            'meeting_days' => [LearningDay::Saturday->value],
            'meeting_time' => '16:00',
            'topic' => 'Pertemuan Sabtu',
        ]);

        $this->actingAs($teacherUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Halaqoh Master Berganda')
            ->assertSee('Pertemuan Sabtu')
            ->assertDontSee('Pertemuan Jumat');
    }

    public function test_teacher_dashboard_ignores_an_occurrence_after_its_recurring_day_is_removed(): void
    {
        Carbon::setTestNow('2026-07-08 08:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        $teacherUser = User::factory()->forTeacher()->create();
        $group = Group::factory()->create([
            'teacher_id' => $teacherUser->teacher_id,
            'teacher_user_id' => $teacherUser->id,
            'name' => 'Halaqoh Sinkronisasi Jadwal',
        ]);
        $master = Schedule::factory()->recurring()->create([
            'group_id' => $group->id,
            'meeting_days' => [
                LearningDay::Saturday->value,
                LearningDay::Wednesday->value,
            ],
            'topic' => 'Materi Sabtu Terbaru',
        ]);
        Schedule::factory()->create([
            'group_id' => $group->id,
            'source_schedule_id' => $master->id,
            'schedule_date' => '2026-07-08',
            'topic' => 'Materi Rabu Obsolete',
        ]);

        $master->update([
            'meeting_days' => [LearningDay::Saturday->value],
        ]);

        $this->actingAs($teacherUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Materi Rabu Obsolete');

        Carbon::setTestNow('2026-07-11 08:00:00');

        $this->actingAs($teacherUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Materi Sabtu Terbaru');

        $master->update([
            'meeting_days' => [
                LearningDay::Saturday->value,
                LearningDay::Wednesday->value,
            ],
        ]);
        Carbon::setTestNow('2026-07-15 08:00:00');

        $this->actingAs($teacherUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Materi Sabtu Terbaru');
    }
}
