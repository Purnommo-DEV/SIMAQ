<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleCode;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_role_index(): void
    {
        $admin = User::factory()->withRole(RoleCode::SuperAdmin)->create();

        $this->actingAs($admin)
            ->get(route('roles.index'))
            ->assertOk()
            ->assertSee('Role Management');
    }

    public function test_admin_role_cannot_view_role_index(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->get(route('roles.index'))
            ->assertForbidden();
    }

    public function test_super_admin_can_crud_custom_role_with_permissions(): void
    {
        $admin = User::factory()->withRole(RoleCode::SuperAdmin)->create();

        $this->actingAs($admin)
            ->postJson(route('roles.store'), [
                'name' => 'Koordinator Halaqoh',
                'description' => 'Mengawasi jadwal dan laporan halaqoh.',
                'permissions' => ['dashboard.view', 'jadwal.view', 'laporan.view'],
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.role.name', 'Koordinator Halaqoh');

        $role = Role::query()->where('name', 'Koordinator Halaqoh')->firstOrFail();
        $this->assertTrue($role->hasPermissionTo('jadwal.view'));

        $this->actingAs($admin)
            ->getJson(route('roles.show', $role))
            ->assertOk()
            ->assertJsonPath('data.role.permissions.1', 'jadwal.view');

        $this->actingAs($admin)
            ->putJson(route('roles.update', $role), [
                'name' => 'Koordinator Pembinaan',
                'description' => 'Mengawasi jurnal pembinaan.',
                'permissions' => ['dashboard.view', 'jurnal.view'],
            ])
            ->assertOk()
            ->assertJsonPath('data.role.name', 'Koordinator Pembinaan');

        $this->assertTrue($role->fresh()->hasPermissionTo('jurnal.view'));

        $this->actingAs($admin)
            ->deleteJson(route('roles.destroy', $role))
            ->assertOk();

        $this->assertDatabaseMissing('roles', [
            'id' => $role->id,
        ]);
    }

    public function test_default_role_cannot_be_deleted(): void
    {
        $admin = User::factory()->withRole(RoleCode::SuperAdmin)->create();
        $role = Role::query()->where('code', RoleCode::SuperAdmin->value)->firstOrFail();

        $this->actingAs($admin)
            ->deleteJson(route('roles.destroy', $role))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);
    }
}
