<?php

namespace Tests\Feature\Master;

use App\Enums\LearningDay;
use App\Enums\MemberGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\LearningJournal;
use App\Models\MemberProfile;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KeanggotaanHalaqohManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_keanggotaan_halaqoh_index(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        [$memberUser, $memberProfile] = $this->createMember([], [
            'name' => 'Ahmad Peserta',
            'username' => 'ahmad_peserta',
        ]);
        LearningJournal::factory()->create([
            'participant_id' => $memberProfile->id,
            'journal_date' => '2026-07-20',
            'topic' => 'Materi Lama',
        ]);
        LearningJournal::factory()->create([
            'participant_id' => $memberProfile->id,
            'journal_date' => '2026-07-21',
            'topic' => 'Materi Terbaru',
        ]);
        Group::factory()->create(['name' => 'Halaqoh Ikhwan A']);

        $this->actingAs($admin)
            ->get(route('keanggotaan-halaqoh.index'))
            ->assertOk()
            ->assertSee('Kelola Anggota Halaqoh')
            ->assertSee('Kelola Keanggotaan Satu Layar')
            ->assertSee('Bulk Membership')
            ->assertSee('Simpan Keanggotaan')
            ->assertSee('Ahmad Peserta')
            ->assertSee('@ahmad_peserta')
            ->assertSee('Pilih halaqoh untuk menampilkan peserta yang dapat dikelola.')
            ->assertDontSee('data-user-id="'.$memberUser->id.'"', false)
            ->assertDontSee('Materi Terbaru')
            ->assertDontSee('Materi Lama')
            ->assertSee('Halaqoh Ikhwan A');

        $group = Group::query()->where('name', 'Halaqoh Ikhwan A')->firstOrFail();

        $this->actingAs($admin)
            ->getJson(route('keanggotaan-halaqoh.members', $group))
            ->assertOk()
            ->assertJsonFragment([
                'user_id' => $memberUser->id,
                'latest_topic' => 'Materi Terbaru',
            ]);
    }

    public function test_teacher_role_cannot_view_keanggotaan_halaqoh_index(): void
    {
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create();

        $this->actingAs($teacherUser)
            ->get(route('keanggotaan-halaqoh.index'))
            ->assertForbidden();
    }

    public function test_membership_picker_only_displays_users_with_an_active_member_profile(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        [$linkedUser, $linkedParticipant] = $this->createMember(['full_name' => 'User Punya Profil']);
        $legacyMember = MemberProfile::factory()->create(['full_name' => 'Peserta Legacy Aktif']);
        $unlinkedParticipant = MemberProfile::factory()->create(['full_name' => 'Peserta Belum Punya Akun']);

        GroupMember::factory()->create(['participant_id' => $legacyMember->id]);
        $group = Group::factory()->create();

        $this->actingAs($admin)
            ->get(route('keanggotaan-halaqoh.index'))
            ->assertOk()
            ->assertSee('User Punya Profil')
            ->assertDontSee('data-user-id="'.$linkedUser->id.'"', false)
            ->assertDontSee('Peserta Legacy Aktif')
            ->assertDontSee('Peserta Belum Punya Akun');

        $this->actingAs($admin)
            ->getJson(route('keanggotaan-halaqoh.members', $group))
            ->assertOk()
            ->assertJsonFragment(['user_id' => $linkedUser->id]);

        $this->assertNotSame($linkedParticipant->id, $unlinkedParticipant->id);
    }

    public function test_group_members_table_uses_membership_relation(): void
    {
        $this->assertTrue(Schema::hasColumn('group_members', 'participant_id'));
        $this->assertTrue(Schema::hasColumn('group_members', 'group_id'));
        $this->assertTrue(Schema::hasColumn('group_members', 'joined_at'));
        $this->assertTrue(Schema::hasColumn('group_members', 'left_at'));
        $this->assertFalse(Schema::hasColumn('participants', 'group_id'));
    }

    public function test_admin_can_load_keanggotaan_halaqoh_datatable(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Ali']);
        $group = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Ikhwan A',
            'day' => LearningDay::Monday->value,
        ]);
        $participant = MemberProfile::factory()->create(['full_name' => 'Ahmad Peserta']);

        GroupMember::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $group->id,
            'joined_at' => '2026-07-04',
        ]);
        GroupMember::factory()->inactive()->create();

        $query = http_build_query([
            'draw' => 6,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Ahmad'],
            'group_id' => $group->id,
            'status' => UserStatus::Active->value,
            'order' => [
                ['column' => 4, 'dir' => 'desc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('keanggotaan-halaqoh.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 6)
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment([
                'participant' => 'Ahmad Peserta',
                'group' => 'Halaqoh Ikhwan A',
                'teacher' => 'Ustadz Ali',
            ]);
    }

    public function test_admin_can_assign_user_to_multiple_halaqoh(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        [$memberUser, $memberProfile] = $this->createMember(['full_name' => 'Ahmad Abdullah']);
        $firstGroup = Group::factory()->create(['name' => 'Halaqoh Pagi']);
        $secondGroup = Group::factory()->create(['name' => 'Halaqoh Sore']);

        $this->actingAs($admin)
            ->postJson(route('keanggotaan-halaqoh.store'), [
                'user_id' => $memberUser->id,
                'group_id' => $firstGroup->id,
                'joined_at' => '2026-07-04',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Keanggotaan halaqoh berhasil disimpan.')
            ->assertJsonPath('data.membership.user_id', $memberUser->id)
            ->assertJsonPath('data.membership.member_label', 'Ahmad Abdullah');

        $this->actingAs($admin)
            ->postJson(route('keanggotaan-halaqoh.store'), [
                'user_id' => $memberUser->id,
                'group_id' => $secondGroup->id,
                'joined_at' => '2026-07-05',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('group_members', [
            'participant_id' => $memberProfile->id,
            'group_id' => $firstGroup->id,
            'status' => UserStatus::Active->value,
        ]);
        $this->assertDatabaseHas('group_members', [
            'participant_id' => $memberProfile->id,
            'group_id' => $secondGroup->id,
            'status' => UserStatus::Active->value,
        ]);
    }

    public function test_duplicate_active_membership_in_same_halaqoh_is_rejected(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $participant = MemberProfile::factory()->create();
        $group = Group::factory()->create();

        GroupMember::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $group->id,
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($admin)
            ->postJson(route('keanggotaan-halaqoh.store'), [
                'participant_id' => $participant->id,
                'group_id' => $group->id,
                'joined_at' => '2026-07-04',
                'status' => UserStatus::Active->value,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['participant_id']);
    }

    public function test_admin_can_fully_synchronize_memberships_without_creating_duplicates(): void
    {
        Carbon::setTestNow('2026-08-23');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $group = Group::factory()->create([
            'name' => 'Tahsin Ikhwan Sinkron',
            'audience_gender' => MemberGender::Male->value,
        ]);
        [$firstUser, $firstProfile] = $this->createMember(['gender' => MemberGender::Male->value], ['name' => 'Ahmad']);
        [$secondUser, $secondProfile] = $this->createMember(['gender' => MemberGender::Male->value], ['name' => 'Budi']);
        [$thirdUser, $thirdProfile] = $this->createMember(['gender' => MemberGender::Male->value], ['name' => 'Rudi']);
        [$fourthUser, $fourthProfile] = $this->createMember(['gender' => MemberGender::Male->value], ['name' => 'Hasan']);

        foreach ([$firstProfile, $secondProfile, $thirdProfile] as $profile) {
            GroupMember::factory()->create([
                'group_id' => $group->id,
                'participant_id' => $profile->id,
                'joined_at' => '2026-08-01',
            ]);
        }

        $synchronize = function (array $userIds) use ($admin, $group) {
            return $this->actingAs($admin)->postJson(route('keanggotaan-halaqoh.synchronize', $group), [
                'joined_at' => '2026-08-23',
                'user_ids' => $userIds,
            ]);
        };

        $synchronize([$firstUser->id, $secondUser->id])
            ->assertOk()
            ->assertJsonPath('message', 'Anggota Halaqoh berhasil diperbarui.');
        $this->assertActiveMembershipProfiles($group, [$firstProfile, $secondProfile]);

        $synchronize([$firstUser->id, $thirdUser->id, $fourthUser->id])->assertOk();
        $this->assertActiveMembershipProfiles($group, [$firstProfile, $thirdProfile, $fourthProfile]);

        $this->actingAs($admin)
            ->postJson(route('keanggotaan-halaqoh.synchronize', $group), [
                'joined_at' => '2026-08-23',
            ])
            ->assertOk();
        $this->assertActiveMembershipProfiles($group, []);

        $synchronize([$firstUser->id, $secondUser->id, $thirdUser->id])->assertOk();
        $synchronize([$firstUser->id, $secondUser->id, $thirdUser->id])->assertOk();
        $this->assertActiveMembershipProfiles($group, [$firstProfile, $secondProfile, $thirdProfile]);

        foreach ([$firstProfile, $secondProfile, $thirdProfile] as $profile) {
            $this->assertSame(1, GroupMember::query()
                ->active()
                ->where('group_id', $group->id)
                ->where('participant_id', $profile->id)
                ->count());
        }
    }

    public function test_membership_manager_filters_candidates_by_group_gender_and_preserves_protected_legacy_membership(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $maleGroup = Group::factory()->create([
            'name' => 'Tahsin Ikhwan Filter',
            'audience_gender' => MemberGender::Male->value,
        ]);
        $femaleGroup = Group::factory()->create([
            'name' => 'Tahsin Akhwat Filter',
            'audience_gender' => MemberGender::Female->value,
        ]);
        [$maleUser] = $this->createMember(['gender' => MemberGender::Male->value], ['name' => 'Ahmad Kandidat']);
        [$femaleUser, $femaleProfile] = $this->createMember(['gender' => MemberGender::Female->value], ['name' => 'Aisyah Kandidat']);
        $legacyMembership = GroupMember::factory()->create([
            'group_id' => $maleGroup->id,
            'participant_id' => $femaleProfile->id,
        ]);

        $this->actingAs($admin)
            ->getJson(route('keanggotaan-halaqoh.members', $maleGroup))
            ->assertOk()
            ->assertJsonPath('data.membership_manager.audience_gender', MemberGender::Male->value)
            ->assertJsonPath('data.membership_manager.candidates.0.user_id', $maleUser->id)
            ->assertJsonCount(1, 'data.membership_manager.candidates')
            ->assertJsonFragment(['id' => $legacyMembership->id]);

        $this->assertDatabaseHas('group_members', [
            'id' => $legacyMembership->id,
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($admin)
            ->getJson(route('keanggotaan-halaqoh.members', $femaleGroup))
            ->assertOk()
            ->assertJsonPath('data.membership_manager.audience_gender', MemberGender::Female->value)
            ->assertJsonPath('data.membership_manager.candidates.0.user_id', $femaleUser->id)
            ->assertJsonCount(1, 'data.membership_manager.candidates');

        $this->actingAs($admin)
            ->postJson(route('keanggotaan-halaqoh.synchronize', $maleGroup), [
                'joined_at' => '2026-08-23',
                'user_ids' => [$femaleUser->id],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user_ids'])
            ->assertJsonPath('errors.user_ids.0', 'Peserta tidak sesuai dengan jenis kelamin Halaqoh.');

        $this->assertDatabaseMissing('group_members', [
            'group_id' => $maleGroup->id,
            'participant_id' => $femaleProfile->id,
            'status' => UserStatus::Inactive->value,
        ]);

        $this->actingAs($admin)
            ->postJson(route('keanggotaan-halaqoh.synchronize', $maleGroup), [
                'joined_at' => '2026-08-23',
                'user_ids' => [],
                'remove_protected_membership_ids' => [$legacyMembership->id],
            ])
            ->assertOk();

        $this->assertDatabaseHas('group_members', [
            'id' => $legacyMembership->id,
            'status' => UserStatus::Inactive->value,
        ]);
    }

    public function test_single_membership_crud_rejects_a_gender_mismatch(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $group = Group::factory()->create(['audience_gender' => MemberGender::Male->value]);
        [$femaleUser, $femaleProfile] = $this->createMember(['gender' => MemberGender::Female->value]);

        $this->actingAs($admin)
            ->postJson(route('keanggotaan-halaqoh.store'), [
                'user_id' => $femaleUser->id,
                'group_id' => $group->id,
                'joined_at' => '2026-08-23',
                'status' => UserStatus::Active->value,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id'])
            ->assertJsonPath('errors.user_id.0', 'Peserta tidak sesuai dengan jenis kelamin Halaqoh.');

        $this->assertDatabaseMissing('group_members', [
            'group_id' => $group->id,
            'participant_id' => $femaleProfile->id,
        ]);
    }

    public function test_store_keanggotaan_halaqoh_validation_returns_422(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $inactiveParticipant = MemberProfile::factory()->inactive()->create();
        $inactiveGroup = Group::factory()->inactive()->create();

        $this->actingAs($admin)
            ->postJson(route('keanggotaan-halaqoh.store'), [
                'participant_id' => $inactiveParticipant->id,
                'group_id' => $inactiveGroup->id,
                'joined_at' => 'bukan-tanggal',
                'status' => 'unknown',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['participant_id', 'group_id', 'joined_at', 'status']);
    }

    public function test_admin_can_show_and_update_keanggotaan_halaqoh(): void
    {
        Carbon::setTestNow('2026-07-04');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Lama']);
        $participant = MemberProfile::factory()->create(['full_name' => 'Nama Lama']);
        $group = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Lama',
        ]);
        $membership = GroupMember::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $group->id,
            'joined_at' => '2026-07-01',
        ]);

        $this->actingAs($admin)
            ->getJson(route('keanggotaan-halaqoh.show', $membership))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.membership.participant_label', 'Nama Lama')
            ->assertJsonPath('data.membership.group_label', 'Halaqoh Lama')
            ->assertJsonPath('data.membership.teacher_label', 'Ustadz Lama');

        $this->actingAs($admin)
            ->putJson(route('keanggotaan-halaqoh.update', $membership), [
                'participant_id' => $participant->id,
                'group_id' => $group->id,
                'joined_at' => '2026-07-01',
                'status' => UserStatus::Inactive->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.membership.status', UserStatus::Inactive->value)
            ->assertJsonPath('data.membership.left_at', '2026-07-04');

        $this->assertDatabaseHas('group_members', [
            'id' => $membership->id,
            'participant_id' => $participant->id,
            'group_id' => $group->id,
            'status' => UserStatus::Inactive->value,
        ]);
        $this->assertSame('2026-07-04', $membership->refresh()->left_at?->format('Y-m-d'));
    }

    public function test_admin_can_deactivate_keanggotaan_halaqoh_without_deleting_history(): void
    {
        Carbon::setTestNow('2026-07-04');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $membership = GroupMember::factory()->create([
            'joined_at' => '2026-07-01',
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($admin)
            ->deleteJson(route('keanggotaan-halaqoh.destroy', $membership))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Keanggotaan halaqoh berhasil dinonaktifkan.');

        $this->assertDatabaseHas('group_members', [
            'id' => $membership->id,
            'status' => UserStatus::Inactive->value,
        ]);
        $this->assertSame('2026-07-04', $membership->refresh()->left_at?->format('Y-m-d'));
        $this->assertDatabaseCount('group_members', 1);
    }

    public function test_teacher_role_cannot_store_keanggotaan_halaqoh(): void
    {
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create();
        $participant = MemberProfile::factory()->create();
        $group = Group::factory()->create();

        $this->actingAs($teacherUser)
            ->postJson(route('keanggotaan-halaqoh.store'), [
                'participant_id' => $participant->id,
                'group_id' => $group->id,
                'joined_at' => '2026-07-04',
                'status' => UserStatus::Active->value,
            ])
            ->assertForbidden();
    }

    /**
     * @param  list<MemberProfile>  $profiles
     */
    private function assertActiveMembershipProfiles(Group $group, array $profiles): void
    {
        $actualProfileIds = GroupMember::query()
            ->active()
            ->where('group_id', $group->id)
            ->orderBy('participant_id')
            ->pluck('participant_id')
            ->map(fn ($profileId) => (int) $profileId)
            ->all();
        $expectedProfileIds = collect($profiles)
            ->pluck('id')
            ->map(fn ($profileId) => (int) $profileId)
            ->sort()
            ->values()
            ->all();

        $this->assertSame($expectedProfileIds, $actualProfileIds);
    }
}
