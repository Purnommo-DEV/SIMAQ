<?php

namespace Tests\Feature\Activity;

use App\Enums\LearningDay;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\Schedule;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JadwalHalaqohManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_jadwal_halaqoh_index(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        Group::factory()->create(['name' => 'Halaqoh Jadwal A']);

        $this->actingAs($admin)
            ->get(route('jadwal-halaqoh.index'))
            ->assertOk()
            ->assertSee('Jadwal Halaqoh')
            ->assertSee('Halaqoh Jadwal A')
            ->assertSee('Tambah Jadwal');
    }

    public function test_teacher_can_view_only_own_jadwal_halaqoh_index_options(): void
    {
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Sendiri']);
        $otherTeacher = Teacher::factory()->create(['full_name' => 'Ustadz Lain']);
        $teacherUser = User::factory()->forTeacher($teacher)->create();

        Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Sendiri',
        ]);
        Group::factory()->create([
            'teacher_id' => $otherTeacher->id,
            'name' => 'Halaqoh Lain',
        ]);

        $this->actingAs($teacherUser)
            ->get(route('jadwal-halaqoh.index'))
            ->assertOk()
            ->assertSee('Halaqoh Sendiri')
            ->assertDontSee('Halaqoh Lain')
            ->assertDontSee('Tambah Jadwal');
    }

    public function test_schedules_table_has_group_and_schedule_date_columns(): void
    {
        $this->assertTrue(Schema::hasColumn('schedules', 'group_id'));
        $this->assertTrue(Schema::hasColumn('schedules', 'schedule_date'));
        $this->assertTrue(Schema::hasColumn('schedules', 'start_time'));
        $this->assertTrue(Schema::hasColumn('schedules', 'end_time'));
        $this->assertTrue(Schema::hasColumn('users', 'teacher_id'));
    }

    public function test_admin_can_load_jadwal_halaqoh_datatable(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Ali']);
        $group = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Ikhwan A',
            'day' => LearningDay::Monday->value,
        ]);

        Schedule::factory()->create([
            'group_id' => $group->id,
            'schedule_date' => '2026-07-04',
            'start_time' => '08:00',
            'end_time' => '09:30',
            'location' => 'Masjid A',
            'topic' => 'Adab Majelis',
        ]);
        Schedule::factory()->inactive()->create([
            'schedule_date' => '2026-08-01',
        ]);

        $query = http_build_query([
            'draw' => 7,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Adab'],
            'group_id' => $group->id,
            'date_from' => '2026-07-01',
            'date_to' => '2026-07-31',
            'status' => UserStatus::Active->value,
            'order' => [
                ['column' => 1, 'dir' => 'asc'],
            ],
        ]);

        $this->actingAs($admin)
            ->getJson(route('jadwal-halaqoh.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 7)
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment([
                'group' => 'Halaqoh Ikhwan A',
                'teacher' => 'Ustadz Ali',
                'topic' => 'Adab Majelis',
            ]);
    }

    public function test_teacher_datatable_is_limited_to_own_groups(): void
    {
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Sendiri']);
        $otherTeacher = Teacher::factory()->create(['full_name' => 'Ustadz Lain']);
        $teacherUser = User::factory()->forTeacher($teacher)->create();

        $ownGroup = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Sendiri',
        ]);
        $otherGroup = Group::factory()->create([
            'teacher_id' => $otherTeacher->id,
            'name' => 'Halaqoh Lain',
        ]);

        Schedule::factory()->create([
            'group_id' => $ownGroup->id,
            'topic' => 'Materi Sendiri',
        ]);
        Schedule::factory()->create([
            'group_id' => $otherGroup->id,
            'topic' => 'Materi Lain',
        ]);

        $query = http_build_query([
            'draw' => 8,
            'start' => 0,
            'length' => 10,
            'order' => [
                ['column' => 1, 'dir' => 'asc'],
            ],
        ]);

        $this->actingAs($teacherUser)
            ->getJson(route('jadwal-halaqoh.datatable').'?'.$query)
            ->assertOk()
            ->assertJsonPath('draw', 8)
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonFragment(['topic' => 'Materi Sendiri'])
            ->assertJsonMissing(['topic' => 'Materi Lain']);
    }

    public function test_admin_can_store_jadwal_halaqoh_with_ajax_response(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $group = Group::factory()->create(['name' => 'Halaqoh Pagi']);

        $this->actingAs($admin)
            ->postJson(route('jadwal-halaqoh.store'), [
                'group_id' => $group->id,
                'schedule_date' => '2026-07-04',
                'start_time' => '08:00',
                'end_time' => '09:30',
                'location' => 'Masjid Al-Falah',
                'topic' => 'Tadabbur Surat Al-Fatihah',
                'notes' => 'Bawa mushaf.',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Jadwal halaqoh berhasil disimpan.')
            ->assertJsonPath('data.schedule.group_label', 'Halaqoh Pagi');

        $this->assertDatabaseHas('schedules', [
            'group_id' => $group->id,
            'location' => 'Masjid Al-Falah',
            'topic' => 'Tadabbur Surat Al-Fatihah',
            'status' => UserStatus::Active->value,
        ]);
        $schedule = Schedule::query()->where('group_id', $group->id)->where('topic', 'Tadabbur Surat Al-Fatihah')->firstOrFail();
        $this->assertSame('2026-07-04', $schedule->schedule_date?->format('Y-m-d'));
    }

    public function test_store_jadwal_halaqoh_validation_returns_422(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $inactiveGroup = Group::factory()->inactive()->create();

        $this->actingAs($admin)
            ->postJson(route('jadwal-halaqoh.store'), [
                'group_id' => $inactiveGroup->id,
                'schedule_date' => 'bukan-tanggal',
                'start_time' => '10:00',
                'end_time' => '09:00',
                'topic' => str_repeat('A', 151),
                'status' => 'unknown',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['group_id', 'schedule_date', 'end_time', 'topic', 'status']);
    }

    public function test_duplicate_active_schedule_slot_is_rejected(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $group = Group::factory()->create();

        Schedule::factory()->create([
            'group_id' => $group->id,
            'schedule_date' => '2026-07-04',
            'start_time' => '08:00',
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($admin)
            ->postJson(route('jadwal-halaqoh.store'), [
                'group_id' => $group->id,
                'schedule_date' => '2026-07-04',
                'start_time' => '08:00',
                'end_time' => '09:30',
                'status' => UserStatus::Active->value,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['schedule_date']);
    }

    public function test_admin_can_show_and_update_jadwal_halaqoh(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Lama']);
        $group = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'name' => 'Halaqoh Lama',
        ]);
        $newGroup = Group::factory()->create(['name' => 'Halaqoh Baru']);
        $schedule = Schedule::factory()->create([
            'group_id' => $group->id,
            'schedule_date' => '2026-07-04',
            'topic' => 'Materi Lama',
        ]);

        $this->actingAs($admin)
            ->getJson(route('jadwal-halaqoh.show', $schedule))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.schedule.group_label', 'Halaqoh Lama')
            ->assertJsonPath('data.schedule.teacher_label', 'Ustadz Lama');

        $this->actingAs($admin)
            ->putJson(route('jadwal-halaqoh.update', $schedule), [
                'group_id' => $newGroup->id,
                'schedule_date' => '2026-07-05',
                'start_time' => '19:00',
                'end_time' => '20:30',
                'location' => 'Ruang Pembinaan',
                'topic' => 'Materi Baru',
                'notes' => 'Catatan baru.',
                'status' => UserStatus::Inactive->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.schedule.group_label', 'Halaqoh Baru')
            ->assertJsonPath('data.schedule.status', UserStatus::Inactive->value);

        $this->assertDatabaseHas('schedules', [
            'id' => $schedule->id,
            'group_id' => $newGroup->id,
            'topic' => 'Materi Baru',
            'status' => UserStatus::Inactive->value,
        ]);
        $this->assertSame('2026-07-05', $schedule->refresh()->schedule_date?->format('Y-m-d'));
    }

    public function test_admin_can_deactivate_jadwal_halaqoh_without_deleting_history(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $schedule = Schedule::factory()->create(['status' => UserStatus::Active->value]);

        $this->actingAs($admin)
            ->deleteJson(route('jadwal-halaqoh.destroy', $schedule))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Jadwal halaqoh berhasil dinonaktifkan.');

        $this->assertDatabaseHas('schedules', [
            'id' => $schedule->id,
            'status' => UserStatus::Inactive->value,
        ]);
        $this->assertDatabaseCount('schedules', 1);
    }

    public function test_teacher_role_cannot_store_jadwal_halaqoh(): void
    {
        $teacherUser = User::factory()->forTeacher()->create();
        $group = Group::factory()->create();

        $this->actingAs($teacherUser)
            ->postJson(route('jadwal-halaqoh.store'), [
                'group_id' => $group->id,
                'schedule_date' => '2026-07-04',
                'start_time' => '08:00',
                'end_time' => '09:00',
                'status' => UserStatus::Active->value,
            ])
            ->assertForbidden();
    }
}
