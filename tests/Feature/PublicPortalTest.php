<?php

namespace Tests\Feature;

use App\Enums\FaqStatus;
use App\Enums\LearningDay;
use App\Enums\MemberGender;
use App\Enums\PublicRegistrationStatus;
use App\Models\Faq;
use App\Models\Group;
use App\Models\MemberProfile;
use App\Models\Schedule;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PublicPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_only_landing_schedule_registration_and_faq(): void
    {
        $group = Group::factory()->create(['name' => 'Tahsin Ikhwan A']);

        Schedule::factory()->create([
            'group_id' => $group->id,
            'schedule_date' => today()->addDay()->toDateString(),
            'topic' => 'Tahsin Dasar',
        ]);

        Faq::factory()->create([
            'question' => 'Apakah program ini gratis?',
            'answer' => 'Ya, program ini gratis.',
            'status' => FaqStatus::Active->value,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('HAQU')
            ->assertSee('Daftar Sekarang')
            ->assertSee('Tahsin Ikhwan A')
            ->assertSee('Apakah program ini gratis?');

        $this->get(route('public.schedules'))
            ->assertOk()
            ->assertSee('Tahsin Ikhwan A');

        $this->get(route('public.registration'))
            ->assertOk()
            ->assertSee('Form Pendaftaran')
            ->assertSee('Tahsin Ikhwan A')
            ->assertDontSee('Riwayat Belajar');

        $this->get(route('public.faq'))
            ->assertOk()
            ->assertSee('Apakah program ini gratis?')
            ->assertSee('Ya, program ini gratis.');

        $this->get('/halaqah')->assertNotFound();
        $this->get('/riwayat-belajar')->assertNotFound();
        $this->postJson('/riwayat-belajar', [])->assertNotFound();
        $this->assertFalse(Route::has('public.halaqoh'));
        $this->assertFalse(Route::has('public.history'));
        $this->assertFalse(Route::has('public.history.lookup'));
    }

    public function test_public_pages_only_display_active_and_upcoming_records(): void
    {
        $activeGroup = Group::factory()->create(['name' => 'Halaqah Aktif Publik']);
        $inactiveGroup = Group::factory()->inactive()->create(['name' => 'Halaqah Nonaktif Rahasia']);

        Schedule::factory()->recurring()->create([
            'group_id' => $activeGroup->id,
            'meeting_days' => [
                LearningDay::Sunday->value,
                LearningDay::Tuesday->value,
                LearningDay::Friday->value,
            ],
            'meeting_time' => "Ba'da Maghrib",
        ]);
        Schedule::factory()->create([
            'group_id' => $activeGroup->id,
            'schedule_date' => today()->subDay()->toDateString(),
            'topic' => 'Jadwal Lama Rahasia',
        ]);
        Schedule::factory()->create([
            'group_id' => $inactiveGroup->id,
            'schedule_date' => today()->addDay()->toDateString(),
            'topic' => 'Jadwal Nonaktif Rahasia',
        ]);

        Faq::factory()->inactive()->create([
            'question' => 'FAQ Nonaktif Rahasia',
        ]);

        $this->get(route('public.schedules'))
            ->assertOk()
            ->assertSee('Halaqah Aktif Publik')
            ->assertSee('Ahad')
            ->assertSee('Selasa')
            ->assertSee('Jumat')
            ->assertSee("Ba'da Maghrib")
            ->assertDontSee('Jadwal Lama Rahasia')
            ->assertDontSee('Jadwal Nonaktif Rahasia');

        $this->get(route('public.faq'))
            ->assertOk()
            ->assertDontSee('FAQ Nonaktif Rahasia');
    }

    public function test_public_schedule_reads_the_latest_recurring_days_after_update(): void
    {
        $group = Group::factory()->create([
            'name' => 'Halaqoh Sinkronisasi Publik',
        ]);
        $master = Schedule::factory()->recurring()->create([
            'group_id' => $group->id,
            'meeting_days' => [
                LearningDay::Saturday->value,
                LearningDay::Wednesday->value,
            ],
        ]);

        $master->update([
            'meeting_days' => [LearningDay::Saturday->value],
        ]);

        $this->get(route('public.schedules'))
            ->assertOk()
            ->assertSee('Halaqoh Sinkronisasi Publik')
            ->assertSee('Sabtu')
            ->assertDontSee('Rabu');
    }

    public function test_public_pages_display_every_active_recurring_master_for_the_same_halaqoh(): void
    {
        $group = Group::factory()->create([
            'name' => 'Halaqoh Jadwal Publik Berganda',
        ]);

        Schedule::factory()->recurring()->create([
            'group_id' => $group->id,
            'meeting_days' => [LearningDay::Wednesday->value],
            'meeting_time' => '08:00',
        ]);
        Schedule::factory()->recurring()->create([
            'group_id' => $group->id,
            'meeting_days' => [LearningDay::Thursday->value],
            'meeting_time' => '16:00',
        ]);

        foreach ([route('home'), route('public.schedules')] as $route) {
            $this->get($route)
                ->assertOk()
                ->assertSee('Halaqoh Jadwal Publik Berganda')
                ->assertSee('Rabu')
                ->assertSee('Kamis')
                ->assertSee('08:00')
                ->assertSee('16:00');
        }
    }

    public function test_public_registration_exposes_the_schedule_and_teacher_display_label_for_each_group(): void
    {
        $teacher = Teacher::factory()->create(['full_name' => 'Ustadz Arif']);
        $group = Group::factory()->create([
            'teacher_id' => $teacher->id,
            'audience_gender' => MemberGender::Male->value,
            'start_time' => '18:15',
            'end_time' => '19:00',
        ]);
        Schedule::factory()->recurring()->create([
            'group_id' => $group->id,
            'meeting_days' => [LearningDay::Friday->value],
            'start_time' => '18:15',
            'end_time' => '19:00',
        ]);

        $this->get(route('public.registration'))
            ->assertOk()
            ->assertSee('Jumat, 18.15-19.00 WIB | Ustadz Arif')
            ->assertSee('"audience_gender":"L"', false);
    }

    public function test_public_registration_creates_an_active_user_and_multiple_memberships(): void
    {
        $this->seed(RoleSeeder::class);

        $group = Group::factory()->create([
            'name' => 'Tahsin Dewasa A',
            'audience_gender' => MemberGender::Male->value,
        ]);
        $secondGroup = Group::factory()->create([
            'name' => 'Tahsin Dewasa B',
            'audience_gender' => MemberGender::Male->value,
        ]);

        $response = $this->postJson(route('public.registration.store'), [
            'full_name' => 'Ahmad Pendaftar',
            'username' => 'ahmad-pendaftar',
            'gender' => MemberGender::Male->value,
            'phone' => '081234567890',
            'address' => 'Dekat Masjid Ummuh',
            'birth_date' => '1995-05-10',
            'group_ids' => [$group->id, $secondGroup->id],
            'notes' => 'Siap mengikuti halaqoh.',
            'password' => 'password-rahasia',
            'password_confirmation' => 'password-rahasia',
            'consent' => '1',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.registration.full_name', 'Ahmad Pendaftar')
            ->assertJsonPath('data.registration.username', 'ahmad-pendaftar')
            ->assertJsonPath('data.registration.group_names.0', 'Tahsin Dewasa A')
            ->assertJsonPath('data.registration.group_names.1', 'Tahsin Dewasa B')
            ->assertJsonPath('data.registration.status', PublicRegistrationStatus::Approved->label());

        $this->assertDatabaseHas('public_registrations', [
            'full_name' => 'Ahmad Pendaftar',
            'username' => 'ahmad-pendaftar',
            'group_id' => $group->id,
            'status' => PublicRegistrationStatus::Approved->value,
        ]);
        $user = User::query()->where('username', 'ahmad-pendaftar')->firstOrFail();
        $this->assertTrue($user->isMember());
        $this->assertSame(2, $user->memberProfiles()->firstOrFail()->memberships()->count());
        $this->assertDatabaseCount('group_members', 2);
    }

    public function test_public_registration_rejects_duplicate_legacy_identity_without_deleting_it(): void
    {
        $group = Group::factory()->create();

        MemberProfile::factory()->create([
            'full_name' => 'User Sudah Ada',
            'gender' => MemberGender::Male->value,
            'phone' => '081211111111',
        ]);

        $this->postJson(route('public.registration.store'), [
            'full_name' => 'User Sudah Ada',
            'username' => 'user-baru',
            'gender' => MemberGender::Male->value,
            'phone' => '081211111111',
            'group_id' => $group->id,
            'password' => 'password-rahasia',
            'password_confirmation' => 'password-rahasia',
            'consent' => '1',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('full_name');

        $this->assertSame(1, MemberProfile::query()->where('phone', '081211111111')->count());
    }

    public function test_public_registration_rejects_a_gender_mismatched_halaqoh(): void
    {
        $group = Group::factory()->create([
            'name' => 'Tahsin Akhwat A',
            'audience_gender' => MemberGender::Female->value,
        ]);

        $this->postJson(route('public.registration.store'), [
            'full_name' => 'Ahmad Salah Pilih',
            'username' => 'ahmad-salah-pilih',
            'gender' => MemberGender::Male->value,
            'phone' => '081233333333',
            'group_id' => $group->id,
            'password' => 'password-rahasia',
            'password_confirmation' => 'password-rahasia',
            'consent' => '1',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('group_id');

        $this->assertDatabaseCount('public_registrations', 0);
    }

    public function test_public_username_availability_is_checked_against_users_and_intake_records(): void
    {
        User::factory()->create(['username' => 'sudah-ada']);

        $this->getJson(route('public.registration.username', ['username' => 'sudah-ada']))
            ->assertOk()
            ->assertJsonPath('data.available', false);

        $this->getJson(route('public.registration.username', ['username' => 'nama-baru']))
            ->assertOk()
            ->assertJsonPath('data.available', true);
    }
}
