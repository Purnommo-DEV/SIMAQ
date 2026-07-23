<?php

namespace Tests\Feature\Dashboard;

use App\Enums\AttendanceStatus;
use App\Enums\RoleCode;
use App\Models\AttendanceDetail;
use App\Models\AttendanceSession;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Participant;
use App\Models\ParticipantJournal;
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
        $participant = Participant::factory()->create(['full_name' => 'Ahmad Dashboard']);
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
            ->assertSee('Peserta Aktif')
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
            'name' => 'Halaqoh Sendiri',
        ]);
        $otherGroup = Group::factory()->create([
            'teacher_id' => $otherTeacher->id,
            'name' => 'Halaqoh Lain',
        ]);
        $participant = Participant::factory()->create(['full_name' => 'Peserta Sendiri']);

        GroupMember::factory()->create([
            'group_id' => $ownGroup->id,
            'participant_id' => $participant->id,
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
        ParticipantJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $ownGroup->id,
            'teacher_id' => $teacher->id,
            'journal_date' => '2026-07-04',
            'topic' => 'Jurnal Sendiri',
        ]);

        $this->actingAs($teacherUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Halaqoh Diampu')
            ->assertSee('Peserta Aktif')
            ->assertSee('Pertemuan Hari Ini')
            ->assertSee('Jadwal Sendiri')
            ->assertSee('Jurnal Sendiri')
            ->assertDontSee('Jadwal Hari Ini')
            ->assertDontSee('Catatan Belajar Saya')
            ->assertDontSee('Pengingat Shalat')
            ->assertDontSee('Jadwal Lain');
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
}
