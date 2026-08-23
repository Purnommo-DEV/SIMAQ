<?php

namespace Tests\Feature\Master;

use App\Enums\LearningDay;
use App\Enums\ProgramCode;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\Program;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HalaqohManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_halaqoh_index(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        Teacher::factory()->create(['full_name' => 'Ustadz Admin']);

        $this->actingAs($admin)
            ->get(route('halaqoh.index'))
            ->assertOk()
            ->assertSee('Master Halaqoh')
            ->assertSee('Ustadz Admin');
    }

    public function test_teacher_role_cannot_view_halaqoh_index(): void
    {
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create();

        $this->actingAs($teacherUser)
            ->get(route('halaqoh.index'))
            ->assertForbidden();
    }

    public function test_groups_table_has_program_and_teacher_foreign_keys(): void
    {
        $this->assertTrue(Schema::hasColumn('groups', 'program_id'));
        $this->assertTrue(Schema::hasColumn('groups', 'teacher_id'));
    }

    public function test_admin_can_load_halaqoh_datatable(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Ali']);

        Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Ikhwan A',
            'day' => LearningDay::Monday->value,
            'location' => 'Masjid A',
        ]);
        Group::factory()->inactive()->create([
            'name' => 'Halaqoh Akhwat B',
            'day' => LearningDay::Friday->value,
        ]);

        $query = http_build_query([
            'draw' => 5,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Ikhwan'],
            'teacher_id' => $teacher->id,
            'day' => LearningDay::Monday->value,
            'order' => [
                ['column' => 1, 'dir' => 'asc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('halaqoh.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 5)
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment(['name' => 'Halaqoh Ikhwan A']);
    }

    public function test_admin_can_store_halaqoh_with_ajax_response(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create();

        $this->actingAs($admin)
            ->postJson(route('halaqoh.store'), [
                'teacher_id' => $teacher->id,
                'name' => 'Halaqoh Ikhwan A',
                'location' => 'Masjid Al-Falah',
                'day' => LearningDay::Saturday->value,
                'start_time' => '08:00',
                'end_time' => '09:30',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Data halaqoh berhasil disimpan.')
            ->assertJsonPath('data.group.program_label', ProgramCode::Halaqoh->label());

        $program = Program::query()->where('code', ProgramCode::Halaqoh->value)->firstOrFail();

        $this->assertDatabaseHas('groups', [
            'program_id' => $program->id,
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Ikhwan A',
            'status' => UserStatus::Active->value,
        ]);
    }

    public function test_admin_can_assign_halaqoh_to_teacher_user_without_existing_master_teacher(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create([
            'name' => 'Ustadz User Baru',
            'teacher_id' => null,
        ]);

        $this->actingAs($admin)
            ->postJson(route('halaqoh.store'), [
                'teacher_user_id' => $teacherUser->id,
                'name' => 'Halaqoh User Guru',
                'location' => 'Ruang Utama',
                'day' => LearningDay::Saturday->value,
                'start_time' => '08:00',
                'end_time' => '09:30',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.group.teacher_user_id', $teacherUser->id)
            ->assertJsonPath('data.group.teacher_label', 'Ustadz User Baru');

        $this->assertDatabaseHas('groups', [
            'name' => 'Halaqoh User Guru',
            'teacher_user_id' => $teacherUser->id,
        ]);
        $this->assertNotNull($teacherUser->refresh()->teacher_id);
    }

    public function test_store_halaqoh_validation_returns_422(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $inactiveTeacher = Teacher::factory()->inactive()->create();

        $this->actingAs($admin)
            ->postJson(route('halaqoh.store'), [
                'teacher_id' => $inactiveTeacher->id,
                'name' => '',
                'day' => 'unknown',
                'start_time' => '10:00',
                'end_time' => '09:00',
                'status' => 'unknown',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['teacher_id', 'name', 'day', 'end_time', 'status']);
    }

    public function test_duplicate_halaqoh_name_is_rejected_for_the_same_teacher_and_schedule(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create();

        Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Ikhwan A',
            'day' => LearningDay::Sunday->value,
            'start_time' => '08:00',
            'end_time' => '09:30',
        ]);

        $this->actingAs($admin)
            ->postJson(route('halaqoh.store'), [
                'teacher_id' => $teacher->id,
                'name' => 'Halaqoh Ikhwan A',
                'location' => 'Lokasi lain',
                'day' => LearningDay::Sunday->value,
                'start_time' => '08:00',
                'end_time' => '09:30',
                'status' => UserStatus::Active->value,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_duplicate_halaqoh_name_is_allowed_for_a_different_day(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create();

        Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Ikhwan A',
            'day' => LearningDay::Wednesday->value,
            'start_time' => '19:00',
            'end_time' => '20:30',
        ]);

        $this->actingAs($admin)
            ->postJson(route('halaqoh.store'), [
                'teacher_id' => $teacher->id,
                'name' => 'Halaqoh Ikhwan A',
                'location' => 'Lokasi lain',
                'day' => LearningDay::Thursday->value,
                'start_time' => '19:00',
                'end_time' => '20:30',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.group.name', 'Halaqoh Ikhwan A');
    }

    public function test_admin_can_show_and_update_halaqoh(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Lama']);
        $newTeacher = Teacher::factory()->create(['full_name' => 'Ustadz Baru']);
        $group = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Lama',
            'day' => LearningDay::Tuesday->value,
        ]);

        $this->actingAs($admin)
            ->getJson(route('halaqoh.show', $group))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.group.name', 'Halaqoh Lama')
            ->assertJsonPath('data.group.teacher_label', 'Ustadz Lama');

        $this->actingAs($admin)
            ->putJson(route('halaqoh.update', $group), [
                'teacher_id' => $newTeacher->id,
                'name' => 'Halaqoh Baru',
                'location' => 'Ruang Pembinaan',
                'day' => LearningDay::Wednesday->value,
                'start_time' => '19:00',
                'end_time' => '20:30',
                'status' => UserStatus::Inactive->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.group.name', 'Halaqoh Baru')
            ->assertJsonPath('data.group.teacher_label', 'Ustadz Baru');

        $this->assertDatabaseHas('groups', [
            'id' => $group->id,
            'teacher_id' => $newTeacher->id,
            'name' => 'Halaqoh Baru',
            'day' => LearningDay::Wednesday->value,
            'status' => UserStatus::Inactive->value,
        ]);
    }

    public function test_admin_can_soft_delete_halaqoh(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $group = Group::factory()->create();

        $this->actingAs($admin)
            ->deleteJson(route('halaqoh.destroy', $group))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted('groups', [
            'id' => $group->id,
        ]);
    }

    public function test_teacher_role_cannot_store_halaqoh(): void
    {
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create();
        $teacher = Teacher::factory()->create();

        $this->actingAs($teacherUser)
            ->postJson(route('halaqoh.store'), [
                'teacher_id' => $teacher->id,
                'name' => 'Tidak Boleh',
                'day' => LearningDay::Monday->value,
                'start_time' => '08:00',
                'end_time' => '09:00',
                'status' => UserStatus::Active->value,
            ])
            ->assertForbidden();
    }
}
