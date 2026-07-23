<?php

namespace Tests\Feature\Participant;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Participant;
use App\Models\ParticipantAccountLink;
use App\Models\ParticipantJournal;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParticipantPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_participant_account_can_log_in_and_reaches_its_dashboard(): void
    {
        [$user] = $this->participantAccount('Peserta Login');

        $this->post(route('login.store'), [
            'email' => $user->username,
            'password' => 'password',
        ])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_participant_dashboard_only_displays_own_halaqah_schedule_and_history(): void
    {
        [$user, $participant] = $this->participantAccount('Ahmad Peserta');
        [, $otherParticipant] = $this->participantAccount('Peserta Lain');
        $teacherUser = User::factory()->withRole(RoleCode::Teacher)->create(['name' => 'Ustadz Portal']);
        $group = Group::factory()->create([
            'teacher_user_id' => $teacherUser->id,
            'name' => 'Halaqah Peserta Mandiri',
        ]);

        GroupMember::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $group->id,
        ]);

        Schedule::factory()->create([
            'group_id' => $group->id,
            'schedule_date' => today()->toDateString(),
            'topic' => 'Tahsin Surat Al Fatihah',
        ]);

        ParticipantJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $group->id,
            'teacher_user_id' => $teacherUser->id,
            'journal_date' => today()->toDateString(),
            'topic' => 'Makhraj Huruf Hijaiyah',
            'note' => 'Latihan huruf yang masih tertukar.',
        ]);

        ParticipantJournal::factory()->create([
            'participant_id' => $otherParticipant->id,
            'group_id' => $group->id,
            'teacher_user_id' => $teacherUser->id,
            'topic' => 'Catatan Rahasia Peserta Lain',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Halaqah Peserta Mandiri')
            ->assertSee('Ustadz Portal')
            ->assertSee('Tahsin Surat Al Fatihah')
            ->assertSee('Makhraj Huruf Hijaiyah')
            ->assertDontSee('Catatan Rahasia Peserta Lain');
    }

    public function test_participant_can_open_read_only_halaqah_schedule_and_complete_history_pages(): void
    {
        [$user, $participant] = $this->participantAccount('Fatimah Peserta');
        $firstTeacher = User::factory()->withRole(RoleCode::Teacher)->create(['name' => 'Ustadzah Pertama']);
        $secondTeacher = User::factory()->withRole(RoleCode::Teacher)->create(['name' => 'Ustadzah Kedua']);
        $group = Group::factory()->create([
            'teacher_user_id' => $firstTeacher->id,
            'name' => 'Halaqah Fatimah',
            'location' => 'Ruang Utama',
        ]);

        GroupMember::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $group->id,
        ]);

        Schedule::factory()->create([
            'group_id' => $group->id,
            'schedule_date' => today()->addDay()->toDateString(),
            'topic' => 'Pertemuan Pekan Depan',
        ]);

        ParticipantJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $group->id,
            'teacher_user_id' => $firstTeacher->id,
            'journal_date' => today()->subDay()->toDateString(),
            'topic' => 'Iqra Halaman 20',
            'note' => 'Perbaiki panjang pendek bacaan.',
            'next_target' => 'Tidak boleh tampil.',
        ]);
        ParticipantJournal::factory()->create([
            'participant_id' => $participant->id,
            'group_id' => $group->id,
            'teacher_user_id' => $secondTeacher->id,
            'journal_date' => today()->toDateString(),
            'topic' => 'Iqra Halaman 21',
            'note' => 'Bacaan sudah lebih lancar.',
        ]);

        $this->actingAs($user)
            ->get(route('participant.halaqoh'))
            ->assertOk()
            ->assertSee('Halaqah Fatimah')
            ->assertSee('Ustadzah Pertama')
            ->assertSee('Ruang Utama');

        $this->actingAs($user)
            ->get(route('participant.schedules'))
            ->assertOk()
            ->assertSee('Pertemuan Pekan Depan');

        $this->actingAs($user)
            ->get(route('participant.history'))
            ->assertOk()
            ->assertSeeInOrder(['Iqra Halaman 21', 'Iqra Halaman 20'])
            ->assertSee('Ustadzah Pertama')
            ->assertSee('Ustadzah Kedua')
            ->assertSee('Perbaiki panjang pendek bacaan.')
            ->assertDontSee('Tidak boleh tampil.')
            ->assertDontSee('Simpan Catatan');
    }

    public function test_participant_cannot_access_teacher_admin_report_or_settings_pages(): void
    {
        [$user] = $this->participantAccount('Peserta Terbatas');

        $this->actingAs($user)->get(route('users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('absensi.index'))->assertForbidden();
        $this->actingAs($user)->get(route('laporan.index'))->assertForbidden();
        $this->actingAs($user)->get(route('faq.index'))->assertForbidden();
    }

    /**
     * @return array{User, Participant}
     */
    private function participantAccount(string $name): array
    {
        $user = User::factory()->withRole(RoleCode::Participant)->create(['name' => $name]);
        $participant = Participant::factory()->create(['full_name' => $name]);

        ParticipantAccountLink::query()->create([
            'participant_id' => $participant->id,
            'user_id' => $user->id,
            'assigned_at' => today()->toDateString(),
            'status' => UserStatus::Active->value,
        ]);

        return [$user, $participant];
    }
}
