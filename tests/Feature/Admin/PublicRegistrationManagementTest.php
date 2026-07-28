<?php

namespace Tests\Feature\Admin;

use App\Enums\MemberGender;
use App\Enums\PublicRegistrationStatus;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\MemberProfile;
use App\Models\PublicRegistration;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicRegistrationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_review_public_registration_queue(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $group = Group::factory()->create([
            'name' => 'Tahsin Ikhwan Review',
            'audience_gender' => MemberGender::Male->value,
        ]);
        $registration = PublicRegistration::factory()->create([
            'group_id' => $group->id,
            'gender' => MemberGender::Male->value,
            'status' => PublicRegistrationStatus::Pending->value,
        ]);

        $this->actingAs($admin)
            ->get(route('registrations.index'))
            ->assertOk()
            ->assertSee('Pendaftaran Masuk')
            ->assertSee('Review pendaftaran publik');

        $this->actingAs($admin)
            ->getJson(route('registrations.datatable', [
                'draw' => 3,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertOk()
            ->assertJsonPath('draw', 3)
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment([
                'full_name' => $registration->full_name,
                'username' => $registration->username,
            ]);
    }

    public function test_administrator_approval_creates_user_profile_and_membership_transactionally(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $memberRole = Role::factory()->create([
            'code' => RoleCode::Member->value,
            'name' => RoleCode::Member->label(),
        ]);
        $group = Group::factory()->create([
            'name' => 'Tahsin Ikhwan Approval',
            'audience_gender' => MemberGender::Male->value,
        ]);
        $registration = PublicRegistration::factory()->create([
            'full_name' => 'Ahmad Approved',
            'username' => 'ahmad-approved',
            'gender' => MemberGender::Male->value,
            'phone' => '081299999999',
            'group_id' => $group->id,
            'status' => PublicRegistrationStatus::Pending->value,
        ]);

        $this->actingAs($admin)
            ->putJson(route('registrations.approve', $registration), [
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.registration.status', PublicRegistrationStatus::Approved->value)
            ->assertJsonPath('data.registration.status_label', PublicRegistrationStatus::Approved->label());

        $user = User::query()
            ->where('username', 'ahmad-approved')
            ->where('role_id', $memberRole->id)
            ->firstOrFail();
        $profile = MemberProfile::query()
            ->where('full_name', 'Ahmad Approved')
            ->firstOrFail();

        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertTrue(password_verify('password-baru', $user->password));
        $this->assertDatabaseHas('public_registrations', [
            'id' => $registration->id,
            'status' => PublicRegistrationStatus::Approved->value,
            'user_id' => $user->id,
            'reviewed_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('participant_teacher_user', [
            'participant_id' => $profile->id,
            'user_id' => $user->id,
            'status' => UserStatus::Active->value,
        ]);
        $this->assertDatabaseHas('group_members', [
            'participant_id' => $profile->id,
            'group_id' => $group->id,
            'status' => UserStatus::Active->value,
        ]);
        $this->assertSame(1, GroupMember::query()
            ->where('participant_id', $profile->id)
            ->where('group_id', $group->id)
            ->where('status', UserStatus::Active->value)
            ->count());
    }

    public function test_administrator_can_reject_registration_without_deleting_intake_history(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $group = Group::factory()->create([
            'name' => 'Tahsin Akhwat Reject',
            'audience_gender' => MemberGender::Female->value,
        ]);
        $registration = PublicRegistration::factory()->create([
            'username' => 'fatimah-rejected',
            'gender' => MemberGender::Female->value,
            'group_id' => $group->id,
            'status' => PublicRegistrationStatus::Pending->value,
        ]);

        $this->actingAs($admin)
            ->putJson(route('registrations.reject', $registration), [
                'decision_notes' => 'Jadwal belum sesuai.',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.registration.status', PublicRegistrationStatus::Rejected->value)
            ->assertJsonPath('data.registration.status_label', PublicRegistrationStatus::Rejected->label());

        $this->assertDatabaseHas('public_registrations', [
            'id' => $registration->id,
            'status' => PublicRegistrationStatus::Rejected->value,
            'reviewed_by' => $admin->id,
            'decision_notes' => 'Jadwal belum sesuai.',
        ]);
        $this->assertDatabaseMissing('users', ['username' => 'fatimah-rejected']);
        $this->assertDatabaseCount('group_members', 0);
    }

    public function test_user_without_registration_permission_cannot_review_queue(): void
    {
        $teacher = User::factory()->forTeacher()->create();

        $this->actingAs($teacher)
            ->get(route('registrations.index'))
            ->assertForbidden();
    }
}
