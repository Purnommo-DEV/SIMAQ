<?php

namespace Tests\Feature\Admin;

use App\Enums\ParticipantGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Participant;
use App\Models\ParticipantAccountLink;
use App\Models\Role;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_user_index(): void
    {
        $admin = User::factory()->withRole(RoleCode::SuperAdmin)->create();

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('User Management');
    }

    public function test_teacher_cannot_view_user_index(): void
    {
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create();

        $this->actingAs($teacherUser)
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_super_admin_can_load_user_datatable(): void
    {
        $admin = User::factory()->withRole(RoleCode::SuperAdmin)->create();
        User::factory()->withRole(RoleCode::Admin)->create([
            'name' => 'Operator SIMAQ',
            'username' => 'operator_simaq',
            'email' => 'operator@simaq.test',
        ]);

        $query = http_build_query([
            'draw' => 5,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Operator'],
            'order' => [
                ['column' => 1, 'dir' => 'asc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('users.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 5)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment(['username' => 'operator_simaq']);
    }

    public function test_super_admin_can_store_update_activate_and_reset_user(): void
    {
        $admin = User::factory()->withRole(RoleCode::SuperAdmin)->create();
        $role = Role::factory()->create(['name' => 'Operator Halaqoh']);
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Akun']);

        $this->actingAs($admin)
            ->postJson(route('users.store'), [
                'name' => 'Akun Baru',
                'username' => 'akun_baru',
                'email' => 'akun@simaq.test',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
                'role_id' => $role->id,
                'teacher_id' => $teacher->id,
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $user = User::query()->where('username', 'akun_baru')->firstOrFail();

        $this->assertTrue($user->roles()->whereKey($role->id)->exists());

        $this->actingAs($admin)
            ->putJson(route('users.update', $user), [
                'name' => 'Akun Ubah',
                'username' => 'akun_ubah',
                'email' => 'ubah@simaq.test',
                'role_id' => $role->id,
                'teacher_id' => null,
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.user.username', 'akun_ubah');

        $this->actingAs($admin)
            ->deleteJson(route('users.destroy', $user))
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'status' => UserStatus::Inactive->value,
        ]);

        $this->actingAs($admin)
            ->putJson(route('users.activate', $user))
            ->assertOk();

        $this->actingAs($admin)
            ->putJson(route('users.reset-password', $user), [
                'password' => 'password-reset',
                'password_confirmation' => 'password-reset',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('password-reset', $user->fresh()->password));
    }

    public function test_super_admin_can_create_participant_account_and_search_it_by_phone_and_role(): void
    {
        $admin = User::factory()->withRole(RoleCode::SuperAdmin)->create();
        $roleOwner = User::factory()->withRole(RoleCode::Participant)->create();
        $participantRole = $roleOwner->role;

        $this->actingAs($admin)
            ->postJson(route('users.store'), [
                'name' => 'Aisyah Peserta',
                'username' => 'aisyah_peserta',
                'email' => 'aisyah@haqu.test',
                'password' => 'password-peserta',
                'password_confirmation' => 'password-peserta',
                'role_id' => $participantRole->id,
                'teacher_id' => null,
                'participant_id' => null,
                'phone' => '081234560001',
                'gender' => ParticipantGender::Female->value,
                'address' => 'Dekat Masjid Ummuh',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.user.role_code', RoleCode::Participant->value)
            ->assertJsonPath('data.user.phone', '081234560001');

        $user = User::query()->where('username', 'aisyah_peserta')->firstOrFail();
        $participant = Participant::query()->where('phone', '081234560001')->firstOrFail();
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create();

        ParticipantAccountLink::query()->create([
            'participant_id' => $participant->id,
            'user_id' => $teacherUser->id,
            'assigned_at' => today()->toDateString(),
            'status' => UserStatus::Active->value,
        ]);

        $this->assertDatabaseHas('participant_teacher_user', [
            'participant_id' => $participant->id,
            'user_id' => $user->id,
            'status' => UserStatus::Active->value,
        ]);

        $query = http_build_query([
            'draw' => 2,
            'start' => 0,
            'length' => 10,
            'role_id' => $participantRole->id,
            'search' => ['value' => '081234560001'],
            'order' => [['column' => 1, 'dir' => 'asc']],
        ]);

        $response = $this->actingAs($admin)
            ->getJson(route('users.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.phone', '081234560001');

        $this->assertStringContainsString('Peserta', $response->json('data.0.role'));

        $searchOnlyQuery = http_build_query([
            'draw' => 3,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => '081234560001'],
            'order' => [['column' => 1, 'dir' => 'asc']],
        ]);

        $this->actingAs($admin)
            ->getJson(route('users.datatable').'?'.$searchOnlyQuery)
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.username', 'aisyah_peserta');
    }

    public function test_participant_profile_cannot_be_linked_to_two_accounts(): void
    {
        $admin = User::factory()->withRole(RoleCode::SuperAdmin)->create();
        $existingUser = User::factory()->withRole(RoleCode::Participant)->create();
        $participant = Participant::factory()->create();

        ParticipantAccountLink::query()->create([
            'participant_id' => $participant->id,
            'user_id' => $existingUser->id,
            'assigned_at' => today()->toDateString(),
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($admin)
            ->postJson(route('users.store'), [
                'name' => $participant->full_name,
                'username' => 'akun_peserta_duplikat',
                'email' => 'duplikat@haqu.test',
                'password' => 'password-peserta',
                'password_confirmation' => 'password-peserta',
                'role_id' => $existingUser->role_id,
                'participant_id' => $participant->id,
                'phone' => $participant->phone,
                'gender' => $participant->gender->value,
                'status' => UserStatus::Active->value,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('participant_id');

        $this->assertDatabaseMissing('users', ['username' => 'akun_peserta_duplikat']);
    }

    public function test_deactivating_participant_account_does_not_change_participant_domain_status(): void
    {
        $admin = User::factory()->withRole(RoleCode::SuperAdmin)->create();
        $participantUser = User::factory()->withRole(RoleCode::Participant)->create();
        $participant = Participant::factory()->create([
            'status' => UserStatus::Active->value,
        ]);

        ParticipantAccountLink::query()->create([
            'participant_id' => $participant->id,
            'user_id' => $participantUser->id,
            'assigned_at' => today()->toDateString(),
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($admin)
            ->deleteJson(route('users.destroy', $participantUser))
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $participantUser->id,
            'status' => UserStatus::Inactive->value,
        ]);
        $this->assertDatabaseHas('participants', [
            'id' => $participant->id,
            'status' => UserStatus::Active->value,
        ]);
        $this->assertDatabaseHas('participant_teacher_user', [
            'participant_id' => $participant->id,
            'user_id' => $participantUser->id,
            'status' => UserStatus::Active->value,
        ]);
    }

    public function test_changing_teacher_to_participant_preserves_old_assignment_row(): void
    {
        $admin = User::factory()->withRole(RoleCode::SuperAdmin)->create();
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create([
            'username' => 'guru_berubah_role',
            'email' => 'guru-berubah-role@haqu.test',
        ]);
        $participantRoleOwner = User::factory()->withRole(RoleCode::Participant)->create();
        $oldAssignedParticipant = Participant::factory()->create();
        $ownParticipant = Participant::factory()->create([
            'full_name' => 'Akun Berubah Role',
            'phone' => '081234560099',
            'gender' => ParticipantGender::Male->value,
        ]);

        $oldLink = ParticipantAccountLink::query()->create([
            'participant_id' => $oldAssignedParticipant->id,
            'user_id' => $teacherUser->id,
            'assigned_at' => '2026-01-10',
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($admin)
            ->putJson(route('users.update', $teacherUser), [
                'name' => 'Akun Berubah Role',
                'username' => $teacherUser->username,
                'email' => $teacherUser->email,
                'role_id' => $participantRoleOwner->role_id,
                'participant_id' => $ownParticipant->id,
                'phone' => '081234560099',
                'gender' => ParticipantGender::Male->value,
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.user.role_code', RoleCode::Participant->value);

        $preservedLink = $oldLink->fresh();

        $this->assertSame('2026-01-10', $preservedLink->assigned_at?->toDateString());
        $this->assertSame(UserStatus::Inactive, $preservedLink->status);
        $this->assertDatabaseHas('participant_teacher_user', [
            'participant_id' => $ownParticipant->id,
            'user_id' => $teacherUser->id,
            'status' => UserStatus::Active->value,
        ]);
        $this->assertDatabaseCount('participant_teacher_user', 2);
    }
}
