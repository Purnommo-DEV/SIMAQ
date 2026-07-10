<?php

namespace Tests\Feature\Master;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_guru_index(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->get(route('guru.index'))
            ->assertOk()
            ->assertSee('Master Guru');
    }

    public function test_teacher_role_cannot_view_guru_index(): void
    {
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create();

        $this->actingAs($teacherUser)
            ->get(route('guru.index'))
            ->assertForbidden();
    }

    public function test_admin_can_load_guru_datatable(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        Teacher::factory()->create(['full_name' => 'Ahmad Halaqoh']);
        Teacher::factory()->inactive()->create(['full_name' => 'Budi Nonaktif']);

        $query = http_build_query([
            'draw' => 3,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Ahmad'],
            'order' => [
                ['column' => 1, 'dir' => 'asc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('guru.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 3)
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment(['full_name' => 'Ahmad Halaqoh']);
    }

    public function test_admin_can_store_guru_with_ajax_response(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->postJson(route('guru.store'), [
                'full_name' => 'Ustadz Salman',
                'phone' => '081234567890',
                'email' => 'salman@simaq.test',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Data guru berhasil disimpan.');

        $this->assertDatabaseHas('teachers', [
            'full_name' => 'Ustadz Salman',
            'email' => 'salman@simaq.test',
            'status' => UserStatus::Active->value,
        ]);
    }

    public function test_store_guru_validation_returns_422(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($admin)
            ->postJson(route('guru.store'), [
                'full_name' => '',
                'email' => 'bukan-email',
                'status' => 'unknown',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['full_name', 'email', 'status']);
    }

    public function test_admin_can_show_and_update_guru(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Nama Lama']);

        $this->actingAs($admin)
            ->getJson(route('guru.show', $teacher))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.teacher.full_name', 'Nama Lama');

        $this->actingAs($admin)
            ->putJson(route('guru.update', $teacher), [
                'full_name' => 'Nama Baru',
                'phone' => '089999999999',
                'email' => 'baru@simaq.test',
                'status' => UserStatus::Inactive->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.teacher.full_name', 'Nama Baru');

        $this->assertDatabaseHas('teachers', [
            'id' => $teacher->id,
            'full_name' => 'Nama Baru',
            'status' => UserStatus::Inactive->value,
        ]);
    }

    public function test_admin_can_soft_delete_guru(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create();

        $this->actingAs($admin)
            ->deleteJson(route('guru.destroy', $teacher))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted('teachers', [
            'id' => $teacher->id,
        ]);
    }

    public function test_teacher_role_cannot_store_guru(): void
    {
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create();

        $this->actingAs($teacherUser)
            ->postJson(route('guru.store'), [
                'full_name' => 'Tidak Boleh',
                'status' => UserStatus::Active->value,
            ])
            ->assertForbidden();
    }
}
