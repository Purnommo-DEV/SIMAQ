<?php

namespace Tests\Feature\Member;

use App\Enums\LearningDay;
use App\Enums\RoleCode;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\LearningJournal;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MemberPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_member_account_can_log_in_and_reaches_its_dashboard(): void
    {
        [$user] = $this->createMember([], ['name' => 'User Login']);

        $this->post(route('login.store'), [
            'email' => $user->username,
            'password' => 'password',
        ])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_member_dashboard_only_displays_own_halaqoh_schedule_and_history(): void
    {
        [$user, $memberProfile] = $this->createMember([], ['name' => 'Ahmad Anggota']);
        [, $otherMemberProfile] = $this->createMember([], ['name' => 'Anggota Lain']);
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create(['name' => 'Ustadz Portal']);
        $group = Group::factory()->create([
            'teacher_user_id' => $teacherUser->id,
            'name' => 'Halaqoh Anggota Mandiri',
        ]);

        GroupMember::factory()->create([
            'participant_id' => $memberProfile->id,
            'group_id' => $group->id,
        ]);

        Schedule::factory()->create([
            'group_id' => $group->id,
            'schedule_date' => today()->toDateString(),
            'topic' => 'Tahsin Surat Al Fatihah',
        ]);

        LearningJournal::factory()->create([
            'participant_id' => $memberProfile->id,
            'group_id' => $group->id,
            'teacher_user_id' => $teacherUser->id,
            'journal_date' => today()->toDateString(),
            'topic' => 'Makhraj Huruf Hijaiyah',
            'note' => 'Latihan huruf yang masih tertukar.',
        ]);

        LearningJournal::factory()->create([
            'participant_id' => $otherMemberProfile->id,
            'group_id' => $group->id,
            'teacher_user_id' => $teacherUser->id,
            'topic' => 'Catatan Rahasia Anggota Lain',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('>User</span>', false)
            ->assertDontSee('>Peserta</span>', false)
            ->assertSee('Halaqoh Anggota Mandiri')
            ->assertSee('Ustadz Portal')
            ->assertSee('Tahsin Surat Al Fatihah')
            ->assertSee('Makhraj Huruf Hijaiyah')
            ->assertDontSee('Catatan Rahasia Anggota Lain');
    }

    public function test_member_can_open_read_only_halaqoh_schedule_and_complete_history_pages(): void
    {
        [$user, $memberProfile] = $this->createMember([], ['name' => 'Fatimah Anggota']);
        $firstTeacher = User::factory()->withRole(RoleCode::Teacher)->create(['name' => 'Ustadzah Pertama']);
        $secondTeacher = User::factory()->withRole(RoleCode::Teacher)->create(['name' => 'Ustadzah Kedua']);
        $group = Group::factory()->create([
            'teacher_user_id' => $firstTeacher->id,
            'name' => 'Halaqah Fatimah',
            'location' => 'Ruang Utama',
        ]);

        GroupMember::factory()->create([
            'participant_id' => $memberProfile->id,
            'group_id' => $group->id,
        ]);

        Schedule::factory()->create([
            'group_id' => $group->id,
            'schedule_date' => today()->addDay()->toDateString(),
            'topic' => 'Pertemuan Pekan Depan',
        ]);

        LearningJournal::factory()->create([
            'participant_id' => $memberProfile->id,
            'group_id' => $group->id,
            'teacher_user_id' => $firstTeacher->id,
            'journal_date' => today()->subDay()->toDateString(),
            'topic' => 'Iqra Halaman 20',
            'note' => 'Perbaiki panjang pendek bacaan.',
            'next_target' => 'Tidak boleh tampil.',
        ]);
        LearningJournal::factory()->create([
            'participant_id' => $memberProfile->id,
            'group_id' => $group->id,
            'teacher_user_id' => $secondTeacher->id,
            'journal_date' => today()->toDateString(),
            'topic' => 'Iqra Halaman 21',
            'note' => 'Bacaan sudah lebih lancar.',
        ]);

        $this->actingAs($user)
            ->get(route('member.halaqoh'))
            ->assertOk()
            ->assertSee('Halaqah Fatimah')
            ->assertSee('Ustadzah Pertama')
            ->assertSee('Ruang Utama');

        $this->actingAs($user)
            ->get(route('member.schedules'))
            ->assertOk()
            ->assertSee('Pertemuan Pekan Depan');

        $this->actingAs($user)
            ->get(route('member.history'))
            ->assertOk()
            ->assertSeeInOrder(['Iqra Halaman 21', 'Iqra Halaman 20'])
            ->assertSeeInOrder(['Progress Terbaru', 'Riwayat Guru Sebelumnya'])
            ->assertSee('Ustadzah Pertama')
            ->assertSee('Ustadzah Kedua')
            ->assertSee('Perbaiki panjang pendek bacaan.')
            ->assertDontSee('Tidak boleh tampil.')
            ->assertDontSee('Simpan Catatan');
    }

    public function test_member_schedule_hides_an_obsolete_occurrence_when_master_does_not_run_today(): void
    {
        Carbon::setTestNow('2026-07-08 08:00:00');
        $this->beforeApplicationDestroyed(fn () => Carbon::setTestNow());

        [$user, $memberProfile] = $this->createMember([], ['name' => 'User Sinkronisasi']);
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create();
        $group = Group::factory()->create([
            'teacher_user_id' => $teacherUser->id,
            'name' => 'Halaqoh User Sinkronisasi',
        ]);
        GroupMember::factory()->create([
            'participant_id' => $memberProfile->id,
            'group_id' => $group->id,
        ]);
        $master = Schedule::factory()->recurring()->create([
            'group_id' => $group->id,
            'meeting_days' => [LearningDay::Saturday->value],
        ]);
        Schedule::factory()->create([
            'group_id' => $group->id,
            'source_schedule_id' => $master->id,
            'schedule_date' => '2026-07-08',
            'topic' => 'Jadwal Rabu Obsolete Untuk User',
        ]);

        $this->actingAs($user)
            ->get(route('member.schedules'))
            ->assertOk()
            ->assertDontSee('Jadwal Rabu Obsolete Untuk User');
    }

    public function test_member_cannot_access_teacher_admin_report_or_settings_pages(): void
    {
        [$user] = $this->createMember([], ['name' => 'User Terbatas']);

        $this->actingAs($user)->get(route('users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('absensi.index'))->assertForbidden();
        $this->actingAs($user)->get(route('laporan.index'))->assertForbidden();
        $this->actingAs($user)->get(route('faq.index'))->assertForbidden();
    }

}
