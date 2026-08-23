<?php

namespace Tests\Feature\Activity;

use App\Enums\LearningDay;
use App\Enums\RoleCode;
use App\Enums\ScheduleType;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\Schedule;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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
        $this->assertTrue(Schema::hasColumn('schedules', 'schedule_type'));
        $this->assertTrue(Schema::hasColumn('schedules', 'source_schedule_id'));
        $this->assertTrue(Schema::hasColumn('schedules', 'meeting_days'));
        $this->assertTrue(Schema::hasColumn('schedules', 'meeting_time'));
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

    public function test_recurring_master_schedule_can_be_created_without_a_calendar_date(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create([
            'name' => 'Ustadz Jadwal Mingguan',
        ]);
        $group = Group::factory()->create([
            'name' => 'Tahsin Ikhwan Mingguan',
        ]);

        $this->actingAs($admin)
            ->postJson(route('jadwal-halaqoh.store'), [
                'schedule_type' => ScheduleType::Recurring->value,
                'group_id' => $group->id,
                'teacher_user_id' => $teacherUser->id,
                'meeting_days' => [
                    LearningDay::Sunday->value,
                    LearningDay::Tuesday->value,
                    LearningDay::Friday->value,
                ],
                'meeting_time' => "Ba'da Maghrib",
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.schedule.schedule_type', ScheduleType::Recurring->value)
            ->assertJsonPath('data.schedule.group_label', 'Tahsin Ikhwan Mingguan')
            ->assertJsonPath('data.schedule.teacher_user_id', $teacherUser->id);

        $master = Schedule::query()
            ->where('group_id', $group->id)
            ->where('schedule_type', ScheduleType::Recurring->value)
            ->firstOrFail();

        $this->assertNull($master->schedule_date);
        $this->assertSame([
            LearningDay::Sunday->value,
            LearningDay::Tuesday->value,
            LearningDay::Friday->value,
        ], $master->meeting_days);
        $this->assertSame("Ba'da Maghrib", $master->meeting_time);
        $this->assertDatabaseHas('groups', [
            'id' => $group->id,
            'teacher_user_id' => $teacherUser->id,
        ]);
    }

    public function test_admin_can_store_multiple_recurring_masters_for_the_same_halaqoh_and_edit_one(): void
    {
        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create();
        $group = Group::factory()->create(['name' => 'Halaqoh Jadwal Berganda']);

        $createSchedule = function (array $meetingDays, string $meetingTime) use ($admin, $teacherUser, $group): Schedule {
            $this->actingAs($admin)
                ->postJson(route('jadwal-halaqoh.store'), [
                    'schedule_type' => ScheduleType::Recurring->value,
                    'group_id' => $group->id,
                    'teacher_user_id' => $teacherUser->id,
                    'meeting_days' => $meetingDays,
                    'meeting_time' => $meetingTime,
                    'status' => UserStatus::Active->value,
                ])
                ->assertOk()
                ->assertJsonPath('success', true);

            return Schedule::query()
                ->recurring()
                ->where('schedules.group_id', $group->id)
                ->where('schedules.meeting_time', $meetingTime)
                ->firstOrFail();
        };

        $wednesday = $createSchedule([LearningDay::Wednesday->value], '08:00');
        $createSchedule([LearningDay::Thursday->value], '08:00');
        $createSchedule([LearningDay::Saturday->value], '08:00');
        $createSchedule([LearningDay::Saturday->value], '16:00');

        $this->assertDatabaseCount('schedules', 4);

        $this->actingAs($admin)
            ->putJson(route('jadwal-halaqoh.update', $wednesday), [
                'schedule_type' => ScheduleType::Recurring->value,
                'group_id' => $group->id,
                'teacher_user_id' => $teacherUser->id,
                'meeting_days' => [LearningDay::Friday->value],
                'meeting_time' => '08:00',
                'status' => UserStatus::Active->value,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame([LearningDay::Friday->value], $wednesday->refresh()->meeting_days);
    }

    public function test_teacher_start_generates_one_occurrence_for_the_current_day(): void
    {
        Carbon::setTestNow('2026-07-05 19:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create([
            'name' => 'Ustadz Mulai Pertemuan',
        ]);
        $group = Group::factory()->create([
            'teacher_user_id' => $teacherUser->id,
            'name' => 'Tahsin Ahad',
        ]);
        $master = Schedule::factory()->recurring()->create([
            'group_id' => $group->id,
            'meeting_days' => [LearningDay::Sunday->value],
            'meeting_time' => "Ba'da Maghrib",
            'status' => UserStatus::Active->value,
        ]);

        $this->assertNull($master->schedule_date);

        $first = $this->actingAs($teacherUser)
            ->postJson(route('dashboard.meetings.start', $master))
            ->assertOk()
            ->assertJsonPath('data.meeting.group_id', $group->id)
            ->assertJsonPath('data.meeting.meeting_date', '2026-07-05');

        $second = $this->actingAs($teacherUser)
            ->postJson(route('dashboard.meetings.start', $master))
            ->assertOk()
            ->assertJsonPath('data.meeting.meeting_date', '2026-07-05');

        $this->assertSame(
            $first->json('data.meeting.schedule_id'),
            $second->json('data.meeting.schedule_id'),
        );
        $this->assertDatabaseCount('schedules', 2);
        $this->assertDatabaseHas('schedules', [
            'id' => $master->id,
            'schedule_type' => ScheduleType::Recurring->value,
            'schedule_date' => null,
        ]);
        $occurrence = Schedule::query()
            ->where('source_schedule_id', $master->id)
            ->where('schedule_type', ScheduleType::Occurrence->value)
            ->firstOrFail();
        $this->assertSame('2026-07-05', $occurrence->schedule_date?->format('Y-m-d'));
    }

    public function test_updating_recurring_days_deactivates_future_obsolete_occurrences_but_preserves_history(): void
    {
        Carbon::setTestNow('2026-07-07 08:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        $admin = User::factory()->withRole(RoleCode::Admin)->create();
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create();
        $group = Group::factory()->create([
            'teacher_user_id' => $teacherUser->id,
        ]);
        $master = Schedule::factory()->recurring()->create([
            'group_id' => $group->id,
            'meeting_days' => [
                LearningDay::Saturday->value,
                LearningDay::Wednesday->value,
            ],
        ]);
        $futureObsolete = Schedule::factory()->create([
            'group_id' => $group->id,
            'source_schedule_id' => $master->id,
            'schedule_date' => '2026-07-08',
            'topic' => 'Pertemuan Rabu Lama',
            'status' => UserStatus::Active->value,
        ]);
        $pastHistory = Schedule::factory()->create([
            'group_id' => $group->id,
            'source_schedule_id' => $master->id,
            'schedule_date' => '2026-07-01',
            'topic' => 'Riwayat Rabu',
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($admin)
            ->putJson(route('jadwal-halaqoh.update', $master), [
                'schedule_type' => ScheduleType::Recurring->value,
                'group_id' => $group->id,
                'teacher_user_id' => $teacherUser->id,
                'meeting_days' => [LearningDay::Saturday->value],
                'meeting_time' => "Ba'da Maghrib",
                'status' => UserStatus::Active->value,
            ])
            ->assertOk();

        $this->assertDatabaseHas('schedules', [
            'id' => $futureObsolete->id,
            'status' => UserStatus::Inactive->value,
        ]);
        $this->assertDatabaseHas('schedules', [
            'id' => $pastHistory->id,
            'status' => UserStatus::Active->value,
        ]);
    }
}
