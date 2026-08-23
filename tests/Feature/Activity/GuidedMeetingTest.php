<?php

namespace Tests\Feature\Activity;

use App\Enums\AttendanceStatus;
use App\Enums\MemberGender;
use App\Enums\UserStatus;
use App\Models\AttendanceDetail;
use App\Models\AttendanceSession;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\LearningJournal;
use App\Models\MemberTeacherAssignment;
use App\Models\Schedule;
use App\Models\Teacher;
use App\Models\User;
use App\Services\GuidedMeetingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GuidedMeetingTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_save_attendance_and_learning_note_in_one_guided_action(): void
    {
        Carbon::setTestNow('2026-07-26 09:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        [$teacherUser, $group, $members] = $this->guidedFixture(2);

        $response = $this->actingAs($teacherUser)
            ->postJson(route('absensi.guided.save', $group), [
                'meeting_date' => '2026-07-26',
                'user_id' => $members[0]->id,
                'status' => AttendanceStatus::Present->value,
                'topic' => 'Iqra 5 halaman 12',
                'note' => 'Latihan makhraj huruf ض.',
                'action' => 'continue',
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.guided.progress.total', 2)
            ->assertJsonPath('data.guided.progress.completed', 1)
            ->assertJsonPath('data.guided.progress.remaining', 1)
            ->assertJsonPath('data.guided.progress.percent', 50)
            ->assertJsonPath('data.guided.meeting_completed', false)
            ->assertJsonPath('data.guided.next_member_id', $members[1]->id);

        $this->assertDatabaseHas('attendance_sessions', [
            'group_id' => $group->id,
            'teacher_user_id' => $teacherUser->id,
        ]);
        $session = AttendanceSession::query()
            ->where('group_id', $group->id)
            ->where('teacher_user_id', $teacherUser->id)
            ->firstOrFail();
        $this->assertSame('2026-07-26', $session->meeting_date?->format('Y-m-d'));
        $this->assertDatabaseHas('attendance_details', [
            'participant_id' => $members[0]->memberProfiles()->firstOrFail()->id,
            'status' => AttendanceStatus::Present->value,
        ]);
        $this->assertDatabaseHas('participant_journals', [
            'participant_id' => $members[0]->memberProfiles()->firstOrFail()->id,
            'teacher_user_id' => $teacherUser->id,
            'topic' => 'Iqra 5 halaman 12',
        ]);
        $this->assertDatabaseCount('attendance_details', 1);
    }

    public function test_absent_participant_is_completed_by_reason_and_finishes_meeting(): void
    {
        Carbon::setTestNow('2026-07-26 09:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        [$teacherUser, $group, $members] = $this->guidedFixture(2);

        $this->actingAs($teacherUser)
            ->postJson(route('absensi.guided.save', $group), [
                'meeting_date' => '2026-07-26',
                'user_id' => $members[0]->id,
                'status' => AttendanceStatus::Present->value,
                'topic' => 'Tahsin surat Al-Fatihah',
                'note' => 'Bacaan semakin stabil.',
                'action' => 'continue',
            ])
            ->assertOk();

        $response = $this->actingAs($teacherUser)
            ->postJson(route('absensi.guided.save', $group), [
                'meeting_date' => '2026-07-26',
                'user_id' => $members[1]->id,
                'status' => AttendanceStatus::Permission->value,
                'absence_reason' => 'Izin keluarga',
                'action' => 'finish',
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.guided.progress.total', 2)
            ->assertJsonPath('data.guided.progress.completed', 2)
            ->assertJsonPath('data.guided.progress.remaining', 0)
            ->assertJsonPath('data.guided.progress.percent', 100)
            ->assertJsonPath('data.guided.meeting_completed', true)
            ->assertJsonPath('data.guided.meeting_status', 'completed');

        $this->assertDatabaseHas('attendance_details', [
            'participant_id' => $members[1]->memberProfiles()->firstOrFail()->id,
            'status' => AttendanceStatus::Permission->value,
            'remark' => 'Izin keluarga',
        ]);
        $this->assertDatabaseCount('participant_journals', 1);
    }

    public function test_guided_update_preserves_existing_note_metadata_and_legacy_attendance_rows(): void
    {
        Carbon::setTestNow('2026-07-26 09:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        [$teacherUser, $group, $members] = $this->guidedFixture(2);
        $firstProfile = $members[0]->memberProfiles()->firstOrFail();
        $legacyProfile = $members[1]->memberProfiles()->firstOrFail();
        $session = AttendanceSession::factory()->create([
            'group_id' => $group->id,
            'teacher_id' => $teacherUser->teacher_id,
            'teacher_user_id' => $teacherUser->id,
            'meeting_date' => '2026-07-26',
        ]);

        AttendanceDetail::factory()->create([
            'attendance_session_id' => $session->id,
            'participant_id' => $firstProfile->id,
            'status' => AttendanceStatus::Permission->value,
            'remark' => 'Catatan lama',
        ]);
        AttendanceDetail::factory()->create([
            'attendance_session_id' => $session->id,
            'participant_id' => $legacyProfile->id,
            'status' => AttendanceStatus::Sick->value,
            'remark' => 'Tetap dipertahankan',
        ]);
        $journal = LearningJournal::factory()->create([
            'participant_id' => $firstProfile->id,
            'group_id' => $group->id,
            'teacher_id' => $teacherUser->teacher_id,
            'teacher_user_id' => $teacherUser->id,
            'journal_date' => '2026-07-26',
            'topic' => 'Materi Lama',
            'note' => 'Catatan Lama',
            'next_target' => 'Metadata historis tetap tersimpan',
        ]);
        $members[1]->update(['status' => UserStatus::Inactive->value]);

        $this->actingAs($teacherUser)
            ->postJson(route('absensi.guided.save', $group), [
                'meeting_date' => '2026-07-26',
                'user_id' => $members[0]->id,
                'status' => AttendanceStatus::Present->value,
                'topic' => 'Materi Baru',
                'note' => 'Catatan Baru',
                'action' => 'finish',
            ])
            ->assertOk()
            ->assertJsonPath('data.guided.meeting_completed', true);

        $this->assertDatabaseHas('attendance_details', [
            'attendance_session_id' => $session->id,
            'participant_id' => $legacyProfile->id,
            'status' => AttendanceStatus::Sick->value,
            'remark' => 'Tetap dipertahankan',
        ]);
        $this->assertDatabaseHas('participant_journals', [
            'id' => $journal->id,
            'topic' => 'Materi Baru',
            'note' => 'Catatan Baru',
            'next_target' => 'Metadata historis tetap tersimpan',
        ]);
        $this->assertDatabaseCount('attendance_details', 2);
    }

    public function test_finish_action_cannot_bypass_remaining_participants(): void
    {
        Carbon::setTestNow('2026-07-26 09:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        [$teacherUser, $group, $members] = $this->guidedFixture(2);

        $this->actingAs($teacherUser)
            ->postJson(route('absensi.guided.save', $group), [
                'meeting_date' => '2026-07-26',
                'user_id' => $members[0]->id,
                'status' => AttendanceStatus::Present->value,
                'topic' => 'Materi',
                'note' => 'Catatan',
                'action' => 'finish',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['action']);

        $this->assertDatabaseCount('attendance_sessions', 0);
        $this->assertDatabaseCount('participant_journals', 0);
    }

    public function test_teacher_cannot_save_guided_note_for_unassigned_group(): void
    {
        $teacherUser = User::factory()->forTeacher()->create();
        $otherTeacher = User::factory()->forTeacher()->create();
        $group = Group::factory()->create([
            'teacher_id' => $otherTeacher->teacher_id,
            'teacher_user_id' => $otherTeacher->id,
        ]);
        [$member] = $this->createMember([], ['name' => 'Peserta Tidak Terlihat']);

        GroupMember::factory()->create([
            'group_id' => $group->id,
            'participant_id' => $member->memberProfiles()->firstOrFail()->id,
        ]);

        $this->actingAs($teacherUser)
            ->postJson(route('absensi.guided.save', $group), [
                'meeting_date' => now()->toDateString(),
                'user_id' => $member->id,
                'status' => AttendanceStatus::Present->value,
                'topic' => 'Tidak boleh',
                'note' => 'Tidak boleh',
                'action' => 'continue',
            ])
            ->assertForbidden();
    }

    public function test_guided_meeting_rejects_an_inactive_group(): void
    {
        [$teacherUser, $group, $members] = $this->guidedFixture(1);
        $group->update(['status' => UserStatus::Inactive->value]);

        $this->actingAs($teacherUser)
            ->postJson(route('absensi.guided.save', $group), [
                'meeting_date' => '2026-07-26',
                'user_id' => $members[0]->id,
                'status' => AttendanceStatus::Present->value,
                'topic' => 'Tidak boleh disimpan',
                'note' => 'Halaqoh nonaktif',
                'action' => 'finish',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['group']);

        $this->assertDatabaseCount('attendance_sessions', 0);
        $this->assertDatabaseCount('participant_journals', 0);
    }

    public function test_teacher_can_search_and_idempotently_add_a_member_from_guided_meeting(): void
    {
        Carbon::setTestNow('2026-07-26 09:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        [$teacherUser, $group] = $this->guidedFixture(0);
        [$candidate, $profile] = $this->createMember([], ['name' => 'Peserta Tambahan']);

        $this->actingAs($teacherUser)
            ->getJson(route('absensi.guided.members', $group).'?search=Tambahan')
            ->assertOk()
            ->assertJsonPath('data.members.0.id', $candidate->id)
            ->assertJsonPath('data.members.0.assigned', false);

        $this->actingAs($teacherUser)
            ->postJson(route('absensi.guided.member.store', $group), [
                'meeting_date' => '2026-07-26',
                'user_id' => $candidate->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.membership.user_id', $candidate->id)
            ->assertJsonPath('data.membership.assigned', true);

        $this->actingAs($teacherUser)
            ->postJson(route('absensi.guided.member.store', $group), [
                'meeting_date' => '2026-07-26',
                'user_id' => $candidate->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.membership.already_assigned', true);

        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'participant_id' => $profile->id,
            'status' => UserStatus::Active->value,
        ]);
        $this->assertDatabaseCount('group_members', 1);
    }

    public function test_guided_quick_add_enforces_the_group_gender_restriction(): void
    {
        Carbon::setTestNow('2026-07-26 09:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        [$teacherUser, $group] = $this->guidedFixture(0);
        $group->update(['audience_gender' => MemberGender::Male->value]);
        [$maleUser, $maleProfile] = $this->createMember(['gender' => MemberGender::Male->value], ['name' => 'Peserta Ikhwan']);
        [$femaleUser, $femaleProfile] = $this->createMember(['gender' => MemberGender::Female->value], ['name' => 'Peserta Akhwat']);

        $this->actingAs($teacherUser)
            ->getJson(route('absensi.guided.members', $group).'?search=Peserta')
            ->assertOk()
            ->assertJsonFragment(['id' => $maleUser->id])
            ->assertJsonMissing(['id' => $femaleUser->id]);

        $this->actingAs($teacherUser)
            ->postJson(route('absensi.guided.member.store', $group), [
                'meeting_date' => '2026-07-26',
                'user_id' => $femaleUser->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id'])
            ->assertJsonPath('errors.user_id.0', 'Peserta tidak sesuai dengan jenis kelamin Halaqoh.');

        $this->assertDatabaseMissing('group_members', [
            'group_id' => $group->id,
            'participant_id' => $femaleProfile->id,
        ]);

        $this->actingAs($teacherUser)
            ->postJson(route('absensi.guided.member.store', $group), [
                'meeting_date' => '2026-07-26',
                'user_id' => $maleUser->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.membership.user_id', $maleUser->id);

        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'participant_id' => $maleProfile->id,
            'status' => UserStatus::Active->value,
        ]);
    }

    public function test_guided_workspace_defaults_new_attendance_to_absent(): void
    {
        Carbon::setTestNow('2026-07-26 09:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        [$teacherUser, $group] = $this->guidedFixture(1);

        $this->actingAs($teacherUser)
            ->get(route('absensi.index', [
                'group_id' => $group->id,
                'meeting_date' => '2026-07-26',
            ]))
            ->assertOk()
            ->assertSee('name="status" value="absent"', false)
            ->assertSee('Pilih status peserta secara eksplisit.')
            ->assertSee('data-guided-history-section', false)
            ->assertSee('data-guided-quick-add-toggle', false);
    }

    public function test_guided_context_does_not_use_an_obsolete_occurrence_day(): void
    {
        Carbon::setTestNow('2026-07-08 08:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        $teacherUser = User::factory()->forTeacher()->create();
        $group = Group::factory()->create([
            'teacher_id' => $teacherUser->teacher_id,
            'teacher_user_id' => $teacherUser->id,
            'day' => 'saturday',
        ]);
        $master = Schedule::factory()->recurring()->create([
            'group_id' => $group->id,
            'meeting_days' => ['saturday'],
        ]);
        Schedule::factory()->create([
            'group_id' => $group->id,
            'source_schedule_id' => $master->id,
            'schedule_date' => '2026-07-08',
            'topic' => 'Materi Rabu Obsolete Guided',
        ]);

        $context = app(GuidedMeetingService::class)->context(
            $group->fresh(),
            Carbon::parse('2026-07-08'),
            $teacherUser,
        );

        $this->assertSame(['Sabtu'], $context['meeting_days']);
        $this->assertSame('Pertemuan Halaqoh', $context['meeting_topic']);
    }

    /**
     * @return array{0:User,1:Group,2:list<User>}
     */
    private function guidedFixture(int $memberCount): array
    {
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Guided']);
        $teacherUser = User::factory()->forTeacher($teacher)->create();
        $group = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'teacher_user_id' => $teacherUser->id,
            'name' => 'Halaqoh Guided',
        ]);
        Schedule::factory()->create([
            'group_id' => $group->id,
            'schedule_date' => '2026-07-26',
            'start_time' => '08:00',
            'end_time' => '09:00',
            'topic' => 'Pertemuan Guided',
        ]);

        $members = [];

        for ($index = 0; $index < $memberCount; $index++) {
            [$member, $profile] = $this->createMember([], [
                'name' => 'Peserta Guided '.($index + 1),
            ]);
            GroupMember::factory()->create([
                'group_id' => $group->id,
                'participant_id' => $profile->id,
                'joined_at' => '2026-07-01',
                'status' => UserStatus::Active->value,
            ]);
            MemberTeacherAssignment::query()->create([
                'participant_id' => $profile->id,
                'user_id' => $teacherUser->id,
                'assigned_at' => '2026-07-01',
                'status' => UserStatus::Active->value,
            ]);
            $members[] = $member;
        }

        return [$teacherUser, $group, $members];
    }
}
