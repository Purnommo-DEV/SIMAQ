<?php

namespace Tests\Feature\Admin;

use App\Enums\MemberGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\MemberProfile;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UserArchitectureRefactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_participant_routes_are_removed_after_dependencies_move_to_users(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->get('/master/peserta')
            ->assertNotFound();

        $this->assertFalse(Route::has('peserta.index'));
        $this->assertFalse(Route::has('peserta.datatable'));
        $this->assertFalse(Route::has('peserta.store'));
        $this->assertFalse(Route::has('peserta.show'));
        $this->assertFalse(Route::has('peserta.update'));
        $this->assertFalse(Route::has('peserta.destroy'));
        $this->assertFalse(Route::has('participant.halaqoh'));
        $this->assertFalse(Route::has('participant.schedules'));
        $this->assertFalse(Route::has('participant.history'));
        $this->assertFalse(Route::has('timeline-peserta.index'));
        $this->assertFalse(Route::has('laporan.peserta.datatable'));
    }

    public function test_administrator_manages_member_identity_from_user_management(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $memberRoleOwner = User::factory()->withRole(RoleCode::Member)->create();

        $this->actingAs($admin)
            ->get(route('users.index', ['role' => RoleCode::Member->value]))
            ->assertOk()
            ->assertSee('Satu pusat data')
            ->assertSee('data-user-filter-toolbar', false)
            ->assertSee('data-role-code="participant"', false)
            ->assertDontSee('Master Peserta')
            ->assertDontSee('Tautkan Riwayat Peserta');

        $this->actingAs($admin)
            ->postJson(route('users.store'), [
                'name' => 'Aisyah Terpadu',
                'username' => 'aisyah_terpadu',
                'email' => 'aisyah-terpadu@haqu.test',
                'password' => 'password-peserta',
                'password_confirmation' => 'password-peserta',
                'role_id' => $memberRoleOwner->role_id,
                'phone' => '081234560777',
                'gender' => MemberGender::Female->value,
                'address' => 'Jl. Halaqah Terpadu',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.user.role_code', RoleCode::Member->value);

        $memberUser = User::query()
            ->where('username', 'aisyah_terpadu')
            ->firstOrFail();
        $memberProfile = MemberProfile::query()
            ->where('phone', '081234560777')
            ->firstOrFail();

        $this->assertDatabaseHas('participant_teacher_user', [
            'participant_id' => $memberProfile->id,
            'user_id' => $memberUser->id,
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($admin)
            ->putJson(route('users.update', $memberUser), [
                'name' => 'Aisyah Terpadu Baru',
                'username' => $memberUser->username,
                'email' => $memberUser->email,
                'role_id' => $memberUser->role_id,
                'phone' => '081234560778',
                'gender' => MemberGender::Female->value,
                'address' => 'Jl. Halaqah Baru',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $memberUser->id,
            'name' => 'Aisyah Terpadu Baru',
        ]);
        $this->assertDatabaseHas('participants', [
            'id' => $memberProfile->id,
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
