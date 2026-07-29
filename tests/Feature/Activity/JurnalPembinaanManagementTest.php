<?php

namespace Tests\Feature\Activity;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\AttendanceSession;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\MemberProfile;
use App\Models\LearningJournal;
use App\Models\MemberTeacherAssignment;
use App\Models\Teacher;
use App\Models\User;
use App\Services\GuruAssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JurnalPembinaanManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_jurnal_pembinaan_index(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $participant = $this->createMemberProfile(['full_name' => 'Ahmad Anggota']);
        Group::factory()->create(['name' => 'Halaqoh Jurnal A']);

        $this->actingAs($admin)
            ->get(route('jurnal-pembinaan.index'))
            ->assertOk()
            ->assertSee('Catatan Belajar Anggota')
            ->assertSee('Ahmad Anggota')
            ->assertSee('Halaqoh Jurnal A')
            ->assertSee('Tambah Catatan');
    }

    public function test_teacher_can_view_only_own_jurnal_index_options(): void
    {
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
        $ownParticipant = $this->createMemberProfile(['full_name' => 'Anggota Sendiri']);
        $otherParticipant = $this->createMemberProfile(['full_name' => 'Anggota Lain']);

        GroupMember::factory()->create([
            'group_id' => $ownGroup->id,
            'participant_id' => $ownParticipant->id,
        ]);
        GroupMember::factory()->create([
            'group_id' => $otherGroup->id,
            'participant_id' => $otherParticipant->id,
        ]);

        $this->actingAs($teacherUser)
            ->get(route('jurnal-pembinaan.index'))
            ->assertOk()
            ->assertSee('Halaqoh Sendiri')
            ->assertSee('Anggota Sendiri')
            ->assertSee('Lihat Riwayat &amp; Catat', false)
            ->assertSee('Tanggal Pertemuan')
            ->assertSee('Pilih tanggal pertemuan apabila catatan diinput setelah kegiatan berlangsung.')
            ->assertDontSee('Halaqoh Lain')
            ->assertDontSee('Anggota Lain');
    }

    public function test_jurnal_index_renders_one_learning_card_per_member_user(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $firstTeacher = Teacher::factory()->create(['full_name' => 'Ustadz Pertama']);
        $secondTeacher = Teacher::factory()->create(['full_name' => 'Ustadz Kedua']);
        $participant = $this->createMemberProfile(['full_name' => 'Ahmad Multi Guru']);
        $firstGroup = Group::factory()->create([
            'teacher_id' => $firstTeacher->id,
            'name' => 'Halaqoh Pertama',
        ]);
        $secondGroup = Group::factory()->create([
            'teacher_id' => $secondTeacher->id,
            'name' => 'Halaqoh Kedua',
        ]);

        GroupMember::factory()->create([
            'group_id' => $firstGroup->id,
            'participant_id' => $participant->id,
        ]);
        GroupMember::factory()->create([
            'group_id' => $secondGroup->id,
            'participant_id' => $participant->id,
        ]);

        LearningJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $firstGroup->id,
            'teacher_id' => $firstTeacher->id,
            'topic' => 'Progress Guru Pertama',
        ]);
        LearningJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $secondGroup->id,
            'teacher_id' => $secondTeacher->id,
            'topic' => 'Progress Guru Kedua',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('jurnal-pembinaan.index'))
            ->assertOk()
            ->assertSee('Satu User, Satu Kartu')
            ->assertSee('Ahmad Multi Guru')
            ->assertSee('2 catatan');

        $this->assertSame(1, substr_count($response->getContent(), 'data-member-learning-card'));
    }

    public function test_participant_journals_table_has_required_columns(): void
    {
        $this->assertTrue(Schema::hasColumn('participant_journals', 'participant_id'));
        $this->assertTrue(Schema::hasColumn('participant_journals', 'group_id'));
        $this->assertTrue(Schema::hasColumn('participant_journals', 'teacher_id'));
        $this->assertTrue(Schema::hasColumn('participant_journals', 'journal_date'));
        $this->assertTrue(Schema::hasColumn('participant_journals', 'topic'));
        $this->assertTrue(Schema::hasColumn('participant_journals', 'note'));
        $this->assertTrue(Schema::hasColumn('participant_journals', 'next_target'));
    }

    public function test_teacher_can_load_members_for_own_group(): void
    {
        $teacher = Teacher::factory()->create();
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $group = Group::factory()->create(['teacher_id' => $teacher->id]);
        [$activeMember, $activeParticipant] = $this->createMember(['full_name' => 'Ahmad Aktif']);
        [$futureMember, $futureParticipant] = $this->createMember(['full_name' => 'Belum Bergabung']);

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

        $this->actingAs($teacherUser)
            ->getJson(route('jurnal-pembinaan.members', $group).'?'.http_build_query(['journal_date' => '2026-07-04']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data.members')
            ->assertJsonFragment([
                'id' => $activeMember->id,
                'full_name' => 'Ahmad Aktif',
                'member_profile_id' => $activeParticipant->id,
            ])
            ->assertJsonMissing([
                'id' => $futureMember->id,
                'full_name' => 'Belum Bergabung',
            ]);
    }

    public function test_admin_can_load_jurnal_pembinaan_datatable(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Ali']);
        $participant = MemberProfile::factory()->create(['full_name' => 'Ahmad Peserta']);
        $group = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Ikhwan A',
        ]);

        LearningJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $group->id,
            'teacher_id' => $teacher->id,
            'journal_date' => '2026-07-04',
            'topic' => 'Adab Majelis',
            'next_target' => 'Murajaah pekan depan',
        ]);
        LearningJournal::factory()->create([
            'journal_date' => '2026-08-01',
            'topic' => 'Materi Lain',
        ]);

        $query = http_build_query([
            'draw' => 11,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Adab'],
            'group_id' => $group->id,
            'participant_id' => $participant->id,
            'date_from' => '2026-07-01',
            'date_to' => '2026-07-31',
            'order' => [
                ['column' => 1, 'dir' => 'desc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('jurnal-pembinaan.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 11)
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment([
                'participant' => 'Ahmad Peserta',
                'group' => 'Halaqoh Ikhwan A',
                'teacher' => 'Ustadz Ali',
                'topic' => 'Adab Majelis',
            ]);
    }

    public function test_teacher_datatable_can_view_cross_group_journals_for_own_participant(): void
    {
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Sendiri']);
        $otherTeacher = Teacher::factory()->create(['full_name' => 'Ustadz Lain']);
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $ownGroup = Group::factory()->create(['teacher_id' => $teacher->id]);
        $otherGroup = Group::factory()->create(['teacher_id' => $otherTeacher->id, 'name' => 'Halaqoh Lain']);
        $visibleParticipant = MemberProfile::factory()->create(['full_name' => 'Ahmad Terlihat']);
        $hiddenParticipant = MemberProfile::factory()->create(['full_name' => 'Budi Tersembunyi']);

        GroupMember::factory()->create([
            'group_id' => $ownGroup->id,
            'participant_id' => $visibleParticipant->id,
        ]);
        GroupMember::factory()->create([
            'group_id' => $otherGroup->id,
            'participant_id' => $hiddenParticipant->id,
        ]);

        LearningJournal::factory()->create([
            'participant_id' => $visibleParticipant->id,
            'group_id' => $otherGroup->id,
            'teacher_id' => $otherTeacher->id,
            'topic' => 'Jurnal Guru Lain',
        ]);
        LearningJournal::factory()->create([
            'participant_id' => $hiddenParticipant->id,
            'group_id' => $otherGroup->id,
            'teacher_id' => $otherTeacher->id,
            'topic' => 'Jurnal Tersembunyi',
        ]);

        $query = http_build_query([
            'draw' => 12,
            'start' => 0,
            'length' => 10,
            'order' => [
                ['column' => 1, 'dir' => 'desc'],
            ],
        ]);

        $this->actingAs($teacherUser)
            ->getJson(route('jurnal-pembinaan.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment(['topic' => 'Jurnal Guru Lain'])
            ->assertJsonMissing(['topic' => 'Jurnal Tersembunyi']);
    }

    public function test_teacher_user_assignment_can_view_full_participant_history_but_update_only_own_journal(): void
    {
        $assignmentService = app(GuruAssignmentService::class);
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create([
            'name' => 'Ustadz Assigned',
            'teacher_id' => null,
        ]);
        $otherTeacherUser = User::factory()->withRole(RoleCode::Teacher)->create([
            'name' => 'Ustadz Lain',
            'teacher_id' => null,
        ]);
        $teacherId = $assignmentService->ensureLegacyTeacherForUser($teacherUser);
        $otherTeacherId = $assignmentService->ensureLegacyTeacherForUser($otherTeacherUser);
        $ownGroup = Group::factory()->create([
            'teacher_id' => $teacherId,
            'teacher_user_id' => $teacherUser->id,
        ]);
        $otherGroup = Group::factory()->create([
            'teacher_id' => $otherTeacherId,
            'teacher_user_id' => $otherTeacherUser->id,
        ]);
        $participant = MemberProfile::factory()->create(['full_name' => 'Peserta Multi Guru']);
        $hiddenParticipant = MemberProfile::factory()->create(['full_name' => 'Peserta Tidak Assigned']);

        GroupMember::factory()->create([
            'group_id' => $ownGroup->id,
            'participant_id' => $participant->id,
            'joined_at' => '2026-07-01',
        ]);
        GroupMember::factory()->create([
            'group_id' => $otherGroup->id,
            'participant_id' => $participant->id,
            'joined_at' => '2026-07-01',
        ]);

        MemberTeacherAssignment::query()->create([
            'participant_id' => $participant->id,
            'user_id' => $teacherUser->id,
            'assigned_at' => '2026-07-01',
            'status' => UserStatus::Active->value,
        ]);
        MemberTeacherAssignment::query()->create([
            'participant_id' => $participant->id,
            'user_id' => $otherTeacherUser->id,
            'assigned_at' => '2026-07-01',
            'status' => UserStatus::Active->value,
        ]);

        $ownJournal = LearningJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $ownGroup->id,
            'teacher_id' => $teacherId,
            'teacher_user_id' => $teacherUser->id,
            'topic' => 'Catatan Sendiri',
        ]);
        $otherJournal = LearningJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $otherGroup->id,
            'teacher_id' => $otherTeacherId,
            'teacher_user_id' => $otherTeacherUser->id,
            'topic' => 'History Guru Lain',
        ]);
        LearningJournal::factory()->create([
            'participant_id' => $hiddenParticipant->id,
            'topic' => 'History Tidak Terlihat',
        ]);

        $query = http_build_query([
            'draw' => 21,
            'start' => 0,
            'length' => 10,
            'order' => [
                ['column' => 1, 'dir' => 'desc'],
            ],
        ]);

        $this->actingAs($teacherUser)
            ->getJson(route('jurnal-pembinaan.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonFragment(['topic' => 'Catatan Sendiri'])
            ->assertJsonFragment(['topic' => 'History Guru Lain'])
            ->assertJsonMissing(['topic' => 'History Tidak Terlihat']);

        $this->actingAs($teacherUser)
            ->getJson(route('jurnal-pembinaan.show', $otherJournal))
            ->assertOk()
            ->assertJsonPath('data.journal.topic', 'History Guru Lain');

        $this->actingAs($teacherUser)
            ->putJson(route('jurnal-pembinaan.update', $otherJournal), [
                'group_id' => $ownGroup->id,
                'participant_id' => $participant->id,
                'journal_date' => '2026-07-04',
                'topic' => 'Tidak Boleh Diubah',
                'note' => 'Guru tidak boleh mengubah catatan guru lain.',
            ])
            ->assertForbidden();

        $this->actingAs($teacherUser)
            ->putJson(route('jurnal-pembinaan.update', $ownJournal), [
                'group_id' => $ownGroup->id,
                'participant_id' => $participant->id,
                'journal_date' => '2026-07-04',
                'topic' => 'Catatan Sendiri Updated',
                'note' => 'Guru boleh mengubah catatan miliknya sendiri.',
            ])
            ->assertOk()
            ->assertJsonPath('data.journal.teacher_user_id', $teacherUser->id)
            ->assertJsonPath('data.journal.topic', 'Catatan Sendiri Updated');

        $this->assertDatabaseHas('participant_teacher_user', [
            'participant_id' => $participant->id,
            'user_id' => $teacherUser->id,
            'status' => UserStatus::Active->value,
        ]);
        $this->assertDatabaseHas('participant_teacher_user', [
            'participant_id' => $participant->id,
            'user_id' => $otherTeacherUser->id,
            'status' => UserStatus::Active->value,
        ]);
        $this->assertDatabaseHas('participant_journals', [
            'id' => $otherJournal->id,
            'topic' => 'History Guru Lain',
        ]);
    }

    public function test_teacher_can_store_jurnal_for_own_group(): void
    {
        $teacher = Teacher::factory()->create();
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $group = Group::factory()->create(['teacher_id' => $teacher->id, 'name' => 'Halaqoh Pagi']);
        $participant = MemberProfile::factory()->create(['full_name' => 'Ahmad']);

        GroupMember::factory()->create([
            'group_id' => $group->id,
            'participant_id' => $participant->id,
            'joined_at' => '2026-07-01',
        ]);

        $existingMeeting = AttendanceSession::factory()->create([
            'group_id' => $group->id,
            'teacher_id' => $teacher->id,
            'teacher_user_id' => $teacherUser->id,
            'meeting_date' => '2026-07-04',
        ]);

        $this->actingAs($teacherUser)
            ->postJson(route('jurnal-pembinaan.store'), [
                'group_id' => $group->id,
                'participant_id' => $participant->id,
                'journal_date' => '2026-07-04',
                'topic' => 'Adab Tilawah',
                'note' => 'Peserta mulai konsisten hadir.',
                'next_target' => 'Murajaah Al-Fatihah.',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Catatan belajar berhasil disimpan.')
            ->assertJsonPath('data.journal.teacher_id', $teacher->id);

        $journal = LearningJournal::query()->where('participant_id', $participant->id)->firstOrFail();

        $this->assertSame('2026-07-04', $journal->journal_date?->format('Y-m-d'));
        $this->assertDatabaseHas('participant_journals', [
            'id' => $journal->id,
            'group_id' => $group->id,
            'teacher_id' => $teacher->id,
            'topic' => 'Adab Tilawah',
        ]);
        $this->assertDatabaseCount('attendance_sessions', 1);
        $this->assertDatabaseHas('attendance_sessions', ['id' => $existingMeeting->id]);
    }

    public function test_teacher_cannot_store_jurnal_for_a_future_date(): void
    {
        $teacher = Teacher::factory()->create();
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $group = Group::factory()->create(['teacher_id' => $teacher->id]);
        $participant = MemberProfile::factory()->create();

        GroupMember::factory()->create([
            'group_id' => $group->id,
            'participant_id' => $participant->id,
            'joined_at' => today()->subDay()->toDateString(),
        ]);

        $this->actingAs($teacherUser)
            ->postJson(route('jurnal-pembinaan.store'), [
                'group_id' => $group->id,
                'participant_id' => $participant->id,
                'journal_date' => today()->addDay()->toDateString(),
                'topic' => 'Tidak boleh future',
                'note' => 'Tanggal ini harus ditolak.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['journal_date']);

        $this->assertDatabaseCount('participant_journals', 0);
        $this->assertDatabaseCount('attendance_sessions', 0);
    }

    public function test_store_jurnal_validation_returns_422(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $group = Group::factory()->inactive()->create();
        $participant = MemberProfile::factory()->inactive()->create();

        $this->actingAs($admin)
            ->postJson(route('jurnal-pembinaan.store'), [
                'group_id' => $group->id,
                'participant_id' => $participant->id,
                'journal_date' => 'bukan-tanggal',
                'topic' => '',
                'note' => '',
                'next_target' => str_repeat('A', 1001),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['group_id', 'participant_id', 'journal_date', 'topic', 'note', 'next_target']);
    }

    public function test_jurnal_participant_must_belong_to_group_membership(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $group = Group::factory()->create();
        $outsideParticipant = MemberProfile::factory()->create();

        $this->actingAs($admin)
            ->postJson(route('jurnal-pembinaan.store'), [
                'group_id' => $group->id,
                'participant_id' => $outsideParticipant->id,
                'journal_date' => '2026-07-04',
                'topic' => 'Validasi peserta',
                'note' => 'Catatan validasi.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['participant_id']);
    }

    public function test_admin_can_show_and_update_jurnal(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Lama']);
        $group = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Lama',
        ]);
        $participant = MemberProfile::factory()->create(['full_name' => 'Ahmad']);
        $journal = LearningJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $group->id,
            'teacher_id' => $teacher->id,
            'journal_date' => '2026-07-04',
            'topic' => 'Materi Lama',
        ]);

        GroupMember::factory()->create([
            'group_id' => $group->id,
            'participant_id' => $participant->id,
            'joined_at' => '2026-07-01',
        ]);

        $this->actingAs($admin)
            ->getJson(route('jurnal-pembinaan.show', $journal))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.journal.participant_label', 'Ahmad')
            ->assertJsonPath('data.journal.teacher_label', 'Ustadz Lama');

        $this->actingAs($admin)
            ->putJson(route('jurnal-pembinaan.update', $journal), [
                'group_id' => $group->id,
                'participant_id' => $participant->id,
                'journal_date' => '2026-07-05',
                'topic' => 'Materi Baru',
                'note' => 'Catatan baru.',
                'next_target' => 'Target baru.',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.journal.topic', 'Materi Baru');

        $this->assertSame('2026-07-05', $journal->refresh()->journal_date?->format('Y-m-d'));
        $this->assertDatabaseHas('participant_journals', [
            'id' => $journal->id,
            'topic' => 'Materi Baru',
            'note' => 'Catatan baru.',
            'next_target' => 'Target baru.',
        ]);
    }

    public function test_teacher_cannot_update_other_teacher_journal_or_delete_journal(): void
    {
        $teacher = Teacher::factory()->create();
        $otherTeacher = Teacher::factory()->create();
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $ownGroup = Group::factory()->create(['teacher_id' => $teacher->id]);
        $otherGroup = Group::factory()->create(['teacher_id' => $otherTeacher->id]);
        $participant = MemberProfile::factory()->create();
        $journal = LearningJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $otherGroup->id,
            'teacher_id' => $otherTeacher->id,
            'topic' => 'Jurnal Guru Lain',
        ]);

        GroupMember::factory()->create([
            'group_id' => $ownGroup->id,
            'participant_id' => $participant->id,
        ]);

        $this->actingAs($teacherUser)
            ->getJson(route('jurnal-pembinaan.show', $journal))
            ->assertOk();

        $this->actingAs($teacherUser)
            ->putJson(route('jurnal-pembinaan.update', $journal), [
                'group_id' => $ownGroup->id,
                'participant_id' => $participant->id,
                'journal_date' => '2026-07-04',
                'topic' => 'Tidak boleh',
                'note' => 'Tidak boleh.',
            ])
            ->assertForbidden();

        $this->actingAs($teacherUser)
            ->deleteJson(route('jurnal-pembinaan.destroy', $journal))
            ->assertForbidden();
    }

    public function test_admin_can_delete_journal_with_permission(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $journal = LearningJournal::factory()->create();

        $this->actingAs($admin)
            ->deleteJson(route('jurnal-pembinaan.destroy', $journal))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('participant_journals', ['id' => $journal->id]);
    }

    public function test_teacher_can_delete_only_own_journal(): void
    {
        $teacher = Teacher::factory()->create();
        $otherTeacher = Teacher::factory()->create();
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $group = Group::factory()->create(['teacher_id' => $teacher->id]);
        $participant = MemberProfile::factory()->create();
        GroupMember::factory()->create([
            'group_id' => $group->id,
            'participant_id' => $participant->id,
        ]);

        $ownJournal = LearningJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $group->id,
            'teacher_id' => $teacher->id,
            'teacher_user_id' => $teacherUser->id,
        ]);
        $otherJournal = LearningJournal::factory()->create([
            'participant_id' => $participant->id,
            'teacher_id' => $otherTeacher->id,
        ]);

        $this->actingAs($teacherUser)
            ->deleteJson(route('jurnal-pembinaan.destroy', $otherJournal))
            ->assertForbidden();

        $this->actingAs($teacherUser)
            ->deleteJson(route('jurnal-pembinaan.destroy', $ownJournal))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('participant_journals', ['id' => $ownJournal->id]);
        $this->assertDatabaseHas('participant_journals', ['id' => $otherJournal->id]);
    }
}
