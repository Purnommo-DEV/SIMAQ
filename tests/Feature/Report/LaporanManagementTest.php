<?php

namespace Tests\Feature\Report;

use App\Enums\AttendanceStatus;
use App\Enums\ParticipantGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\AttendanceDetail;
use App\Models\AttendanceSession;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Participant;
use App\Models\ParticipantJournal;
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
            ->assertSee('Data Peserta')
            ->assertSee('Riwayat Pembinaan');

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

    public function test_admin_can_load_participant_report_datatable(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $participant = Participant::factory()->create([
            'full_name' => 'Ahmad Laporan',
            'gender' => ParticipantGender::Male->value,
            'status' => UserStatus::Active->value,
        ]);
        $group = Group::factory()->create();

        GroupMember::factory()->create([
            'group_id' => $group->id,
            'participant_id' => $participant->id,
        ]);
        ParticipantJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $group->id,
            'teacher_id' => $group->teacher_id,
        ]);

        $query = http_build_query([
            'draw' => 16,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Ahmad'],
            'gender' => ParticipantGender::Male->value,
            'status' => UserStatus::Active->value,
            'order' => [
                ['column' => 1, 'dir' => 'asc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('laporan.peserta.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 16)
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment([
                'full_name' => 'Ahmad Laporan',
                'active_memberships_count' => 1,
                'journals_count' => 1,
            ]);
    }

    public function test_admin_can_load_journal_report_datatable(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Jurnal']);
        $participant = Participant::factory()->create(['full_name' => 'Peserta Jurnal']);
        $group = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Jurnal',
        ]);

        ParticipantJournal::factory()->create([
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
