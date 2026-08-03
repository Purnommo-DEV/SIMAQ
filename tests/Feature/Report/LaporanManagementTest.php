<?php

namespace Tests\Feature\Report;

use App\Enums\AttendanceStatus;
use App\Enums\MemberGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\AttendanceDetail;
use App\Models\AttendanceSession;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\MemberProfile;
use App\Models\LearningJournal;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_laporan_index_and_teacher_cannot(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacherUser = User::factory()->forTeacher()->create();

        $this->actingAs($admin)
            ->get(route('laporan.index'))
            ->assertOk()
            ->assertSee('Laporan')
            ->assertSee('Rekap Absensi')
            ->assertSee('Data User Halaqoh')
            ->assertSee('Riwayat Catatan Belajar');

        $this->actingAs($teacherUser)
            ->get(route('laporan.index'))
            ->assertForbidden();
    }

    public function test_admin_can_load_attendance_report_datatable(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Laporan']);
        $group = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Laporan',
        ]);
        $session = AttendanceSession::factory()->create([
            'group_id' => $group->id,
            'teacher_id' => $teacher->id,
            'meeting_date' => '2026-07-04',
            'topic' => 'Absensi Laporan',
        ]);

        AttendanceDetail::factory()->create([
            'attendance_session_id' => $session->id,
            'status' => AttendanceStatus::Present->value,
        ]);
        AttendanceDetail::factory()->create([
            'attendance_session_id' => $session->id,
            'status' => AttendanceStatus::Sick->value,
        ]);

        $query = http_build_query([
            'draw' => 15,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Absensi'],
            'group_id' => $group->id,
            'date_from' => '2026-07-01',
            'date_to' => '2026-07-31',
            'order' => [
                ['column' => 1, 'dir' => 'desc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('laporan.absensi.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 15)
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment([
                'group' => 'Halaqoh Laporan',
                'teacher' => 'Ustadz Laporan',
                'topic' => 'Absensi Laporan',
                'details_count' => 2,
                'present_count' => 1,
                'sick_count' => 1,
            ]);
    }

    public function test_admin_can_load_real_monthly_report_summary(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Bulanan']);
        $group = Group::factory()->create(['teacher_id' => $teacher->id]);
        $participant = MemberProfile::factory()->create(['full_name' => 'Peserta Bulanan']);
        GroupMember::factory()->create([
            'group_id' => $group->id,
            'participant_id' => $participant->id,
            'joined_at' => '2026-07-01',
        ]);
        $session = AttendanceSession::factory()->create([
            'group_id' => $group->id,
            'teacher_id' => $teacher->id,
            'meeting_date' => '2026-07-12',
        ]);
        AttendanceDetail::factory()->create([
            'attendance_session_id' => $session->id,
            'participant_id' => $participant->id,
            'status' => AttendanceStatus::Present->value,
        ]);

        $this->actingAs($admin)
            ->getJson(route('laporan.monthly-summary', ['month' => '2026-07']))
            ->assertOk()
            ->assertJsonPath('data.month', '2026-07')
            ->assertJsonPath('data.metrics.total_meetings', 1)
            ->assertJsonPath('data.metrics.total_attendance', 1)
            ->assertJsonPath('data.metrics.present', 1)
            ->assertJsonPath('data.metrics.average_attendance', 100)
            ->assertJsonPath('data.metrics.active_participants', 1);
    }

    public function test_admin_can_load_member_report_datatable(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        [$member, $memberProfile] = $this->createMember([
            'full_name' => 'Ahmad Laporan',
            'gender' => MemberGender::Male->value,
            'status' => UserStatus::Active->value,
        ]);
        $group = Group::factory()->create();

        GroupMember::factory()->create([
            'group_id' => $group->id,
            'participant_id' => $memberProfile->id,
        ]);
        LearningJournal::factory()->create([
            'participant_id' => $memberProfile->id,
            'group_id' => $group->id,
            'teacher_id' => $group->teacher_id,
        ]);

        $query = http_build_query([
            'draw' => 16,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Ahmad'],
            'gender' => MemberGender::Male->value,
            'status' => UserStatus::Active->value,
            'order' => [
                ['column' => 1, 'dir' => 'asc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('laporan.anggota.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 16)
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment([
                'name' => $member->name,
                'full_name' => 'Ahmad Laporan',
                'active_memberships_count' => 1,
                'journals_count' => 1,
            ]);
    }

    public function test_admin_can_load_journal_report_datatable(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Jurnal']);
        $participant = MemberProfile::factory()->create(['full_name' => 'Peserta Jurnal']);
        $group = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Jurnal',
        ]);

        LearningJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $group->id,
            'teacher_id' => $teacher->id,
            'journal_date' => '2026-07-04',
            'topic' => 'Jurnal Laporan',
            'next_target' => 'Target laporan',
        ]);

        $query = http_build_query([
            'draw' => 17,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Jurnal'],
            'group_id' => $group->id,
            'participant_id' => $participant->id,
            'date_from' => '2026-07-01',
            'date_to' => '2026-07-31',
            'order' => [
                ['column' => 1, 'dir' => 'desc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('laporan.jurnal.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 17)
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment([
                'participant' => 'Peserta Jurnal',
                'group' => 'Halaqoh Jurnal',
                'teacher' => 'Ustadz Jurnal',
                'topic' => 'Jurnal Laporan',
                'next_target' => 'Target laporan',
            ]);
    }
}
