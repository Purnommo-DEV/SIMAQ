<?php

namespace Tests\Feature\Activity;

use App\Enums\AttendanceStatus;
use App\Enums\RoleCode;
use App\Models\AttendanceDetail;
use App\Models\AttendanceSession;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\MemberProfile;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AbsensiManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_absensi_index(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        Group::factory()->create(['name' => 'Halaqoh Absensi A']);

        $this->actingAs($admin)
            ->get(route('absensi.index'))
            ->assertOk()
            ->assertSee('Absensi')
            ->assertSee('Halaqoh Absensi A')
            ->assertSee('Input Absensi');
    }

    public function test_teacher_can_view_only_own_absensi_index_options(): void
    {
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Sendiri']);
        $otherTeacher = Teacher::factory()->create(['full_name' => 'Ustadz Lain']);
        $teacherUser = User::factory()->forTeacher($teacher)->create();

        Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Sendiri',
        ]);
        Group::factory()->create([
            'teacher_id' => $otherTeacher->id,
            'name' => 'Halaqoh Lain',
        ]);

        $this->actingAs($teacherUser)
            ->get(route('absensi.index'))
            ->assertOk()
            ->assertSee('Pilih pertemuan dari Dashboard')
            ->assertSee('Pertemuan Halaqoh')
            ->assertSee('<title>Pertemuan - HAQU</title>', false)
            ->assertDontSee('Input Absensi')
            ->assertDontSee('absensi-table')
            ->assertDontSee('Halaqoh Lain');
    }

    public function test_attendance_tables_have_required_columns(): void
    {
        $this->assertTrue(Schema::hasColumn('attendance_sessions', 'group_id'));
        $this->assertTrue(Schema::hasColumn('attendance_sessions', 'teacher_id'));
        $this->assertTrue(Schema::hasColumn('attendance_sessions', 'meeting_date'));
        $this->assertTrue(Schema::hasColumn('attendance_details', 'attendance_session_id'));
        $this->assertTrue(Schema::hasColumn('attendance_details', 'participant_id'));
        $this->assertTrue(Schema::hasColumn('attendance_details', 'status'));
    }

    public function test_teacher_can_load_active_members_for_own_group(): void
    {
        $teacher = Teacher::factory()->create();
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $group = Group::factory()->create(['teacher_id' => $teacher->id]);
        $activeParticipant = $this->createMemberProfile(['full_name' => 'Ahmad Aktif']);
        $futureParticipant = $this->createMemberProfile(['full_name' => 'Belum Bergabung']);
        $leftParticipant = $this->createMemberProfile(['full_name' => 'Sudah Keluar']);

        GroupMember::factory()->create([
            'group_id' => $group->id,
            'participant_id' => $activeParticipant->id,
            'joined_at' => '2026-07-01',
        ]);
        GroupMember::factory()->create([
            'group_id' => $group->id,
            'participant_id' => $futureParticipant->id,
            'joined_at' => '2026-07-10',
        ]);
        GroupMember::factory()->inactive()->create([
            'group_id' => $group->id,
            'participant_id' => $leftParticipant->id,
            'joined_at' => '2026-06-01',
            'left_at' => '2026-07-02',
        ]);

        $this->actingAs($teacherUser)
            ->getJson(route('absensi.members', $group).'?'.http_build_query(['meeting_date' => '2026-07-04']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data.members')
            ->assertJsonFragment(['full_name' => 'Ahmad Aktif'])
            ->assertJsonMissing(['full_name' => 'Belum Bergabung'])
            ->assertJsonMissing(['full_name' => 'Sudah Keluar']);
    }

    public function test_admin_can_load_absensi_datatable_with_summary_counts(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Ali']);
        $group = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Ikhwan A',
        ]);
        $session = AttendanceSession::factory()->create([
            'group_id' => $group->id,
            'teacher_id' => $teacher->id,
            'meeting_date' => '2026-07-04',
            'topic' => 'Adab Majelis',
        ]);
        $otherSession = AttendanceSession::factory()->create([
            'meeting_date' => '2026-08-01',
            'topic' => 'Materi Lain',
        ]);

        AttendanceDetail::factory()->create([
            'attendance_session_id' => $session->id,
            'status' => AttendanceStatus::Present->value,
        ]);
        AttendanceDetail::factory()->create([
            'attendance_session_id' => $session->id,
            'status' => AttendanceStatus::Absent->value,
        ]);
        AttendanceDetail::factory()->create([
            'attendance_session_id' => $otherSession->id,
            'status' => AttendanceStatus::Sick->value,
        ]);

        $query = http_build_query([
            'draw' => 9,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Adab'],
            'group_id' => $group->id,
            'date_from' => '2026-07-01',
            'date_to' => '2026-07-31',
            'order' => [
                ['column' => 1, 'dir' => 'desc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('absensi.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 9)
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment([
                'group' => 'Halaqoh Ikhwan A',
                'teacher' => 'Ustadz Ali',
                'topic' => 'Adab Majelis',
                'details_count' => 2,
                'present_count' => 1,
                'absent_count' => 1,
            ]);
    }

    public function test_teacher_datatable_is_limited_to_own_attendance(): void
    {
        $teacher = Teacher::factory()->create();
        $otherTeacher = Teacher::factory()->create();
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $ownGroup = Group::factory()->create(['teacher_id' => $teacher->id, 'name' => 'Halaqoh Sendiri']);
        $otherGroup = Group::factory()->create(['teacher_id' => $otherTeacher->id, 'name' => 'Halaqoh Lain']);

        AttendanceSession::factory()->create([
            'group_id' => $ownGroup->id,
            'teacher_id' => $teacher->id,
            'topic' => 'Materi Sendiri',
        ]);
        AttendanceSession::factory()->create([
            'group_id' => $otherGroup->id,
            'teacher_id' => $otherTeacher->id,
            'topic' => 'Materi Lain',
        ]);

        $query = http_build_query([
            'draw' => 10,
            'start' => 0,
            'length' => 10,
            'order' => [
                ['column' => 1, 'dir' => 'desc'],
            ],
        ]);

        $this->actingAs($teacherUser)
            ->getJson(route('absensi.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment(['topic' => 'Materi Sendiri'])
            ->assertJsonMissing(['topic' => 'Materi Lain']);
    }

    public function test_teacher_can_store_attendance_for_own_group(): void
    {
        $teacher = Teacher::factory()->create();
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $group = Group::factory()->create(['teacher_id' => $teacher->id, 'name' => 'Halaqoh Pagi']);
        $firstParticipant = MemberProfile::factory()->create(['full_name' => 'Ahmad']);
        $secondParticipant = MemberProfile::factory()->create(['full_name' => 'Fatimah']);

        GroupMember::factory()->create([
            'group_id' => $group->id,
            'participant_id' => $firstParticipant->id,
            'joined_at' => '2026-07-01',
        ]);
        GroupMember::factory()->create([
            'group_id' => $group->id,
            'participant_id' => $secondParticipant->id,
            'joined_at' => '2026-07-01',
        ]);

        $this->actingAs($teacherUser)
            ->postJson(route('absensi.store'), [
                'group_id' => $group->id,
                'meeting_date' => '2026-07-04',
                'topic' => 'Tadabbur Surat Al-Fatihah',
                'notes' => 'Pertemuan rutin.',
                'details' => [
                    [
                        'participant_id' => $firstParticipant->id,
                        'status' => AttendanceStatus::Present->value,
                        'remark' => null,
                    ],
                    [
                        'participant_id' => $secondParticipant->id,
                        'status' => AttendanceStatus::Permission->value,
                        'remark' => 'Izin keluarga.',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Absensi berhasil disimpan.')
            ->assertJsonPath('data.attendance.teacher_id', $teacher->id);

        $session = AttendanceSession::query()->where('group_id', $group->id)->firstOrFail();

        $this->assertSame('2026-07-04', $session->meeting_date?->format('Y-m-d'));
        $this->assertDatabaseHas('attendance_sessions', [
            'id' => $session->id,
            'teacher_id' => $teacher->id,
            'topic' => 'Tadabbur Surat Al-Fatihah',
        ]);
        $this->assertDatabaseHas('attendance_details', [
            'attendance_session_id' => $session->id,
            'participant_id' => $secondParticipant->id,
            'status' => AttendanceStatus::Permission->value,
            'remark' => 'Izin keluarga.',
        ]);
    }

    public function test_store_absensi_validation_returns_422(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $inactiveGroup = Group::factory()->inactive()->create();

        $this->actingAs($admin)
            ->postJson(route('absensi.store'), [
                'group_id' => $inactiveGroup->id,
                'meeting_date' => 'bukan-tanggal',
                'topic' => '',
                'details' => [],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['group_id', 'meeting_date', 'topic', 'details']);
    }

    public function test_duplicate_attendance_group_date_is_rejected(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $group = Group::factory()->create();
        $participant = MemberProfile::factory()->create();

        GroupMember::factory()->create([
            'group_id' => $group->id,
            'participant_id' => $participant->id,
            'joined_at' => '2026-07-01',
        ]);
        AttendanceSession::factory()->create([
            'group_id' => $group->id,
            'teacher_id' => $group->teacher_id,
            'meeting_date' => '2026-07-04',
        ]);

        $this->actingAs($admin)
            ->postJson(route('absensi.store'), [
                'group_id' => $group->id,
                'meeting_date' => '2026-07-04',
                'topic' => 'Duplikat',
                'details' => [
                    [
                        'participant_id' => $participant->id,
                        'status' => AttendanceStatus::Present->value,
                    ],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['meeting_date']);
    }

    public function test_attendance_detail_must_belong_to_group_membership(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $group = Group::factory()->create();
        $outsideParticipant = MemberProfile::factory()->create();

        $this->actingAs($admin)
            ->postJson(route('absensi.store'), [
                'group_id' => $group->id,
                'meeting_date' => '2026-07-04',
                'topic' => 'Validasi peserta',
                'details' => [
                    [
                        'participant_id' => $outsideParticipant->id,
                        'status' => AttendanceStatus::Present->value,
                    ],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['details']);
    }

    public function test_admin_can_show_and_update_absensi(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Lama']);
        $group = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Lama',
        ]);
        $firstParticipant = MemberProfile::factory()->create(['full_name' => 'Ahmad']);
        $secondParticipant = MemberProfile::factory()->create(['full_name' => 'Fatimah']);
        $session = AttendanceSession::factory()->create([
            'group_id' => $group->id,
            'teacher_id' => $teacher->id,
            'meeting_date' => '2026-07-04',
            'topic' => 'Materi Lama',
        ]);

        foreach ([$firstParticipant, $secondParticipant] as $participant) {
            GroupMember::factory()->create([
                'group_id' => $group->id,
                'participant_id' => $participant->id,
                'joined_at' => '2026-07-01',
            ]);
            AttendanceDetail::factory()->create([
                'attendance_session_id' => $session->id,
                'participant_id' => $participant->id,
                'status' => AttendanceStatus::Present->value,
            ]);
        }

        $this->actingAs($admin)
            ->getJson(route('absensi.show', $session))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.attendance.group_label', 'Halaqoh Lama')
            ->assertJsonPath('data.attendance.teacher_label', 'Ustadz Lama')
            ->assertJsonCount(2, 'data.attendance.details');

        $this->actingAs($admin)
            ->putJson(route('absensi.update', $session), [
                'group_id' => $group->id,
                'meeting_date' => '2026-07-05',
                'topic' => 'Materi Baru',
                'notes' => 'Catatan baru.',
                'details' => [
                    [
                        'participant_id' => $firstParticipant->id,
                        'status' => AttendanceStatus::Sick->value,
                        'remark' => 'Demam.',
                    ],
                    [
                        'participant_id' => $secondParticipant->id,
                        'status' => AttendanceStatus::Absent->value,
                        'remark' => null,
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.attendance.topic', 'Materi Baru');

        $this->assertSame('2026-07-05', $session->refresh()->meeting_date?->format('Y-m-d'));
        $this->assertDatabaseHas('attendance_details', [
            'attendance_session_id' => $session->id,
            'participant_id' => $firstParticipant->id,
            'status' => AttendanceStatus::Sick->value,
            'remark' => 'Demam.',
        ]);
    }

    public function test_admin_can_delete_absensi_with_details(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $session = AttendanceSession::factory()->create();
        AttendanceDetail::factory()->create(['attendance_session_id' => $session->id]);

        $this->actingAs($admin)
            ->deleteJson(route('absensi.destroy', $session))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Absensi berhasil dihapus.');

        $this->assertDatabaseMissing('attendance_sessions', [
            'id' => $session->id,
        ]);
        $this->assertDatabaseCount('attendance_details', 0);
    }

    public function test_teacher_cannot_store_absensi_for_other_group_or_delete_absensi(): void
    {
        $teacher = Teacher::factory()->create();
        $otherTeacher = Teacher::factory()->create();
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $otherGroup = Group::factory()->create(['teacher_id' => $otherTeacher->id]);
        $participant = MemberProfile::factory()->create();
        $session = AttendanceSession::factory()->create([
            'group_id' => $otherGroup->id,
            'teacher_id' => $otherTeacher->id,
        ]);

        GroupMember::factory()->create([
            'group_id' => $otherGroup->id,
            'participant_id' => $participant->id,
            'joined_at' => '2026-07-01',
        ]);

        $this->actingAs($teacherUser)
            ->postJson(route('absensi.store'), [
                'group_id' => $otherGroup->id,
                'meeting_date' => '2026-07-04',
                'topic' => 'Tidak boleh',
                'details' => [
                    [
                        'participant_id' => $participant->id,
                        'status' => AttendanceStatus::Present->value,
                    ],
                ],
            ])
            ->assertForbidden();

        $this->actingAs($teacherUser)
            ->deleteJson(route('absensi.destroy', $session))
            ->assertForbidden();
    }
}
