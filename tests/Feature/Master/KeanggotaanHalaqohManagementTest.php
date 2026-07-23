<?php

namespace Tests\Feature\Master;

use App\Enums\LearningDay;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Participant;
use App\Models\ParticipantAccountLink;
use App\Models\ParticipantJournal;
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
        $participantUser = User::factory()->withRole(RoleCode::Participant)->create([
            'name' => 'Ahmad Peserta',
            'username' => 'ahmad_peserta',
        ]);
        $participant = Participant::factory()->create(['full_name' => 'Ahmad Peserta']);
        ParticipantAccountLink::query()->create([
            'participant_id' => $participant->id,
            'user_id' => $participantUser->id,
            'assigned_at' => today()->toDateString(),
            'status' => UserStatus::Active->value,
        ]);
        ParticipantJournal::factory()->create([
            'participant_id' => $participant->id,
            'journal_date' => '2026-07-20',
            'topic' => 'Materi Lama',
        ]);
        ParticipantJournal::factory()->create([
            'participant_id' => $participant->id,
            'journal_date' => '2026-07-21',
            'topic' => 'Materi Terbaru',
        ]);
        Group::factory()->create(['name' => 'Halaqoh Ikhwan A']);

        $this->actingAs($admin)
            ->get(route('keanggotaan-halaqoh.index'))
            ->assertOk()
            ->assertSee('Keanggotaan Halaqoh')
            ->assertSee('Kelola Keanggotaan Satu Layar')
            ->assertSee('Bulk Membership')
            ->assertSee('Save Membership')
            ->assertSee('Ahmad Peserta')
            ->assertSee('@ahmad_peserta')
            ->assertSee('data-user-id="'.$participantUser->id.'"', false)
            ->assertSee('data-membership-assignable="true"', false)
            ->assertSee('Materi Terbaru')
            ->assertDontSee('Materi Lama')
            ->assertSee('Halaqoh Ikhwan A');
    }

    public function test_teacher_role_cannot_view_keanggotaan_halaqoh_index(): void
    {
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create();

        $this->actingAs($teacherUser)
            ->get(route('keanggotaan-halaqoh.index'))
            ->assertForbidden();
    }

    public function test_new_membership_picker_uses_participant_accounts_but_keeps_existing_legacy_members_visible(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $linkedUser = User::factory()->withRole(RoleCode::Participant)->create(['name' => 'Peserta Punya Akun']);
        $linkedParticipant = Participant::factory()->create(['full_name' => 'Peserta Punya Akun']);
        $legacyMember = Participant::factory()->create(['full_name' => 'Peserta Legacy Aktif']);
        $unlinkedParticipant = Participant::factory()->create(['full_name' => 'Peserta Belum Punya Akun']);

        ParticipantAccountLink::query()->create([
            'participant_id' => $linkedParticipant->id,
            'user_id' => $linkedUser->id,
            'assigned_at' => today()->toDateString(),
            'status' => UserStatus::Active->value,
        ]);
        GroupMember::factory()->create(['participant_id' => $legacyMember->id]);

        $this->actingAs($admin)
            ->get(route('keanggotaan-halaqoh.index'))
            ->assertOk()
            ->assertSee('Peserta Punya Akun')
            ->assertSee('Peserta Legacy Aktif')
            ->assertSee('Riwayat lama')
            ->assertSee('data-membership-assignable="false"', false)
            ->assertDontSee('Peserta Belum Punya Akun');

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
        $participant = Participant::factory()->create(['full_name' => 'Ahmad Peserta']);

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

    public function test_admin_can_store_participant_in_multiple_halaqoh(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $participant = Participant::factory()->create(['full_name' => 'Ahmad Abdullah']);
        $firstGroup = Group::factory()->create(['name' => 'Halaqoh Pagi']);
        $secondGroup = Group::factory()->create(['name' => 'Halaqoh Sore']);

        $this->actingAs($admin)
            ->postJson(route('keanggotaan-halaqoh.store'), [
                'participant_id' => $participant->id,
                'group_id' => $firstGroup->id,
                'joined_at' => '2026-07-04',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Keanggotaan halaqoh berhasil disimpan.')
            ->assertJsonPath('data.membership.participant_label', 'Ahmad Abdullah');

        $this->actingAs($admin)
            ->postJson(route('keanggotaan-halaqoh.store'), [
                'participant_id' => $participant->id,
                'group_id' => $secondGroup->id,
                'joined_at' => '2026-07-05',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('group_members', [
            'participant_id' => $participant->id,
            'group_id' => $firstGroup->id,
            'status' => UserStatus::Active->value,
        ]);
        $this->assertDatabaseHas('group_members', [
            'participant_id' => $participant->id,
            'group_id' => $secondGroup->id,
            'status' => UserStatus::Active->value,
        ]);
    }

    public function test_duplicate_active_membership_in_same_halaqoh_is_rejected(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $participant = Participant::factory()->create();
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

    public function test_store_keanggotaan_halaqoh_validation_returns_422(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $inactiveParticipant = Participant::factory()->inactive()->create();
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
        $participant = Participant::factory()->create(['full_name' => 'Nama Lama']);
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
        $participant = Participant::factory()->create();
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
}
