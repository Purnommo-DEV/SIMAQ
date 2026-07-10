<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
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
}
