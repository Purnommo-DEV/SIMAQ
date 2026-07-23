<?php

namespace Tests\Feature\Admin;

use App\Enums\ParticipantGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Participant;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UserArchitectureRefactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_master_peserta_entry_redirects_to_filtered_user_management(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->get(route('peserta.index'))
            ->assertRedirect('/admin/users?role=participant');

        $this->assertFalse(Route::has('peserta.datatable'));
        $this->assertFalse(Route::has('peserta.store'));
        $this->assertFalse(Route::has('peserta.show'));
        $this->assertFalse(Route::has('peserta.update'));
        $this->assertFalse(Route::has('peserta.destroy'));
    }

    public function test_administrator_manages_participant_identity_from_user_management(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $participantRoleOwner = User::factory()->withRole(RoleCode::Participant)->create();

        $this->actingAs($admin)
            ->get(route('users.index', ['role' => RoleCode::Participant->value]))
            ->assertOk()
            ->assertSee('Satu pusat data')
            ->assertSee('data-user-filter-toolbar', false)
            ->assertSee('data-role-code="participant"', false)
            ->assertDontSee('Master Peserta');

        $this->actingAs($admin)
            ->postJson(route('users.store'), [
                'name' => 'Aisyah Terpadu',
                'username' => 'aisyah_terpadu',
                'email' => 'aisyah-terpadu@haqu.test',
                'password' => 'password-peserta',
                'password_confirmation' => 'password-peserta',
                'role_id' => $participantRoleOwner->role_id,
                'participant_id' => null,
                'phone' => '081234560777',
                'gender' => ParticipantGender::Female->value,
                'address' => 'Jl. Halaqah Terpadu',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.user.role_code', RoleCode::Participant->value);

        $participantUser = User::query()
            ->where('username', 'aisyah_terpadu')
            ->firstOrFail();
        $participant = Participant::query()
            ->where('phone', '081234560777')
            ->firstOrFail();

        $this->assertDatabaseHas('participant_teacher_user', [
            'participant_id' => $participant->id,
            'user_id' => $participantUser->id,
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($admin)
            ->putJson(route('users.update', $participantUser), [
                'name' => 'Aisyah Terpadu Baru',
                'username' => $participantUser->username,
                'email' => $participantUser->email,
                'role_id' => $participantUser->role_id,
                'participant_id' => $participant->id,
                'phone' => '081234560778',
                'gender' => ParticipantGender::Female->value,
                'address' => 'Jl. Halaqah Baru',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $participantUser->id,
            'name' => 'Aisyah Terpadu Baru',
        ]);
        $this->assertDatabaseHas('participants', [
            'id' => $participant->id,
            'full_name' => 'Aisyah Terpadu Baru',
            'phone' => '081234560778',
        ]);
    }

    public function test_permission_catalog_exposes_user_management_without_master_peserta(): void
    {
        $permissions = PermissionCatalog::names();

        $this->assertContains('user.view', $permissions);
        $this->assertContains('user.create', $permissions);
        $this->assertContains('user.update', $permissions);
        $this->assertFalse(
            collect($permissions)->contains(
                fn (string $permission) => str_starts_with($permission, 'peserta.'),
            ),
        );
    }
}
