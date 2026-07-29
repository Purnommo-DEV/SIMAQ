<?php

namespace Tests\Feature\Activity;

use App\Enums\RoleCode;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\LearningJournal;
use App\Models\MemberTeacherAssignment;
use App\Models\Teacher;
use App\Models\User;
use App\Enums\UserStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_learning_history_index(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->get(route('learning-history.index'))
            ->assertOk()
            ->assertSee('Riwayat Belajar');
    }

    public function test_teacher_can_view_learning_history_without_participant_routes(): void
    {
        $teacherUser = User::factory()->forTeacher()->create();

        $this->actingAs($teacherUser)
            ->get(route('learning-history.index'))
            ->assertOk()
            ->assertSee('Riwayat Belajar')
            ->assertSee('Dashboard')
            ->assertSee('Pertemuan')
            ->assertSee('Jadwal Saya')
            ->assertSee('Halaqoh Saya')
            ->assertDontSee('href="'.route('learning-history.index').'"', false)
            ->assertSee(route('jadwal-halaqoh.index'), false)
            ->assertSee(route('jurnal-pembinaan.index'), false);

        $this->actingAs($teacherUser)
            ->get('/master/peserta')
            ->assertNotFound();
    }

    public function test_admin_can_load_learning_history_datatable(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        [, $memberProfile] = $this->createMember([], ['name' => 'Ahmad Riwayat']);
        [, $otherMemberProfile] = $this->createMember([], ['name' => 'Budi Lain']);

        LearningJournal::factory()->create([
            'participant_id' => $memberProfile->id,
            'journal_date' => '2026-07-04',
            'topic' => 'Jurnal Pertama',
        ]);
        LearningJournal::factory()->create([
            'participant_id' => $memberProfile->id,
            'journal_date' => '2026-07-05',
            'topic' => 'Jurnal Kedua',
        ]);
        LearningJournal::factory()->create([
            'participant_id' => $otherMemberProfile->id,
            'journal_date' => '2026-07-06',
            'topic' => 'Jurnal Lain',
        ]);

        $query = http_build_query([
            'draw' => 13,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Ahmad'],
            'order' => [
                ['column' => 1, 'dir' => 'asc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('learning-history.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 13)
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment([
                'full_name' => 'Ahmad Riwayat',
                'journals_count' => 2,
                'latest_journal' => '05/07/2026',
            ]);
    }

    public function test_teacher_datatable_is_limited_to_assigned_members(): void
    {
        $teacher = Teacher::factory()->create();
        $otherTeacher = Teacher::factory()->create();
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $ownGroup = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Sendiri',
        ]);
        $otherGroup = Group::factory()->create(['teacher_id' => $otherTeacher->id]);
        [, $ownMemberProfile] = $this->createMember([], ['name' => 'Anggota Sendiri']);
        [, $otherMemberProfile] = $this->createMember([], ['name' => 'Anggota Lain']);

        GroupMember::factory()->create([
            'group_id' => $ownGroup->id,
            'participant_id' => $ownMemberProfile->id,
        ]);
        GroupMember::factory()->create([
            'group_id' => $otherGroup->id,
            'participant_id' => $otherMemberProfile->id,
        ]);

        LearningJournal::factory()->create([
            'participant_id' => $ownMemberProfile->id,
            'group_id' => $ownGroup->id,
            'journal_date' => now()->toDateString(),
            'topic' => 'Iqra 5 Halaman 12',
        ]);

        $query = http_build_query([
            'draw' => 14,
            'start' => 0,
            'length' => 10,
            'order' => [
                ['column' => 1, 'dir' => 'asc'],
            ],
        ]);

        $this->actingAs($teacherUser)
            ->getJson(route('learning-history.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment(['full_name' => 'Anggota Sendiri'])
            ->assertJsonFragment(['group_label' => 'Halaqoh Sendiri'])
            ->assertJsonFragment(['latest_topic' => 'Iqra 5 Halaman 12'])
            ->assertJsonMissing(['full_name' => 'Anggota Lain']);
    }

    public function test_teacher_can_view_cross_group_history_for_assigned_member(): void
    {
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Sendiri']);
        $otherTeacher = Teacher::factory()->create(['full_name' => 'Ustadz Lain']);
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $ownGroup = Group::factory()->create(['teacher_id' => $teacher->id]);
        $otherGroup = Group::factory()->create(['teacher_id' => $otherTeacher->id, 'name' => 'Halaqoh Lain']);
        [$member, $memberProfile] = $this->createMember([], ['name' => 'Ahmad Riwayat']);

        GroupMember::factory()->create([
            'group_id' => $ownGroup->id,
            'participant_id' => $memberProfile->id,
        ]);

        LearningJournal::factory()->create([
            'participant_id' => $memberProfile->id,
            'group_id' => $ownGroup->id,
            'teacher_id' => $teacher->id,
            'journal_date' => '2026-07-04',
            'topic' => 'Jurnal Sendiri',
        ]);
        LearningJournal::factory()->create([
            'participant_id' => $memberProfile->id,
            'group_id' => $otherGroup->id,
            'teacher_id' => $otherTeacher->id,
            'journal_date' => '2026-07-05',
            'topic' => 'Jurnal Guru Lain',
        ]);

        $this->actingAs($teacherUser)
            ->getJson(route('learning-history.show', $member))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.member.name', 'Ahmad Riwayat')
            ->assertJsonCount(2, 'data.journals')
            ->assertJsonPath('data.journals.0.timeline_status', 'current')
            ->assertJsonPath('data.journals.0.timeline_status_label', 'Guru Saat Ini')
            ->assertJsonPath('data.journals.0.can_update', false)
            ->assertJsonPath('data.journals.0.is_read_only', true)
            ->assertJsonPath('data.journals.1.timeline_status', 'previous')
            ->assertJsonPath('data.journals.1.timeline_status_label', 'Riwayat Guru Sebelumnya')
            ->assertJsonPath('data.journals.1.can_update', true)
            ->assertJsonPath('data.journals.1.is_read_only', false)
            ->assertJsonFragment(['topic' => 'Jurnal Sendiri'])
            ->assertJsonFragment(['topic' => 'Jurnal Guru Lain']);
    }

    public function test_teacher_cannot_view_unrelated_member_history(): void
    {
        $teacherUser = User::factory()->forTeacher()->create();
        [$member] = $this->createMember();

        $this->actingAs($teacherUser)
            ->getJson(route('learning-history.show', $member))
            ->assertForbidden();
    }

    public function test_history_continuity_follows_current_teacher_after_reassignment(): void
    {
        $assignmentService = app(\App\Services\GuruAssignmentService::class);
        $previousTeacher = User::factory()->withRole(RoleCode::Teacher)->create([
            'name' => 'Ustadz Ahmad',
            'teacher_id' => null,
        ]);
        $currentTeacher = User::factory()->withRole(RoleCode::Teacher)->create([
            'name' => 'Ustadz Yusuf',
            'teacher_id' => null,
        ]);
        $previousTeacherId = $assignmentService->ensureLegacyTeacherForUser($previousTeacher);
        $currentTeacherId = $assignmentService->ensureLegacyTeacherForUser($currentTeacher);
        $previousGroup = Group::factory()->create([
            'teacher_id' => $previousTeacherId,
            'teacher_user_id' => $previousTeacher->id,
            'name' => 'Halaqoh Ahmad',
        ]);
        $currentGroup = Group::factory()->create([
            'teacher_id' => $currentTeacherId,
            'teacher_user_id' => $currentTeacher->id,
            'name' => 'Halaqoh Yusuf',
        ]);
        [$member, $memberProfile] = $this->createMember([], ['name' => 'Rudi Continuity']);

        GroupMember::factory()->create([
            'group_id' => $previousGroup->id,
            'participant_id' => $memberProfile->id,
            'joined_at' => '2026-07-01',
            'left_at' => '2026-07-27',
            'status' => UserStatus::Inactive->value,
        ]);
        GroupMember::factory()->create([
            'group_id' => $currentGroup->id,
            'participant_id' => $memberProfile->id,
            'joined_at' => '2026-07-28',
            'status' => UserStatus::Active->value,
        ]);
        MemberTeacherAssignment::query()->create([
            'participant_id' => $memberProfile->id,
            'user_id' => $previousTeacher->id,
            'assigned_at' => '2026-07-01',
            'ended_at' => '2026-07-27',
            'status' => UserStatus::Inactive->value,
        ]);
        MemberTeacherAssignment::query()->create([
            'participant_id' => $memberProfile->id,
            'user_id' => $currentTeacher->id,
            'assigned_at' => '2026-07-28',
            'status' => UserStatus::Active->value,
        ]);

        $previousJournal = LearningJournal::factory()->create([
            'participant_id' => $memberProfile->id,
            'group_id' => $previousGroup->id,
            'teacher_id' => $previousTeacherId,
            'teacher_user_id' => $previousTeacher->id,
            'journal_date' => '2026-07-04',
            'topic' => 'Iqra 3 Halaman 10',
        ]);
        $currentJournal = LearningJournal::factory()->create([
            'participant_id' => $memberProfile->id,
            'group_id' => $currentGroup->id,
            'teacher_id' => $currentTeacherId,
            'teacher_user_id' => $currentTeacher->id,
            'journal_date' => '2026-07-28',
            'topic' => 'Iqra 3 Halaman 20',
        ]);

        $this->actingAs($currentTeacher)
            ->getJson(route('learning-history.show', $member))
            ->assertOk()
            ->assertJsonCount(2, 'data.journals')
            ->assertJsonPath('data.journals.0.id', $currentJournal->id)
            ->assertJsonPath('data.journals.0.can_update', true)
            ->assertJsonPath('data.journals.0.can_delete', true)
            ->assertJsonPath('data.journals.1.id', $previousJournal->id)
            ->assertJsonPath('data.journals.1.can_update', false)
            ->assertJsonPath('data.journals.1.can_delete', false)
            ->assertJsonFragment(['topic' => 'Iqra 3 Halaman 10'])
            ->assertJsonFragment(['topic' => 'Iqra 3 Halaman 20']);

        $this->actingAs($previousTeacher)
            ->getJson(route('learning-history.show', $member))
            ->assertForbidden();

        $this->actingAs($previousTeacher)
            ->putJson(route('jurnal-pembinaan.update', $previousJournal), [
                'group_id' => $previousGroup->id,
                'participant_id' => $memberProfile->id,
                'journal_date' => '2026-07-04',
                'topic' => 'Tidak boleh diubah setelah reassignment',
                'note' => 'Akses Guru lama harus ditutup.',
            ])
            ->assertForbidden();

        $this->actingAs($previousTeacher)
            ->deleteJson(route('jurnal-pembinaan.destroy', $previousJournal))
            ->assertForbidden();

        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->getJson(route('learning-history.show', $member))
            ->assertOk()
            ->assertJsonCount(2, 'data.journals');
    }
}
