<?php

namespace Tests\Feature;

use App\Enums\FaqStatus;
use App\Enums\ParticipantGender;
use App\Enums\UserStatus;
use App\Models\Faq;
use App\Models\Group;
use App\Models\Participant;
use App\Models\Schedule;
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

        Schedule::factory()->create([
            'group_id' => $activeGroup->id,
            'schedule_date' => today()->addDay()->toDateString(),
            'topic' => 'Jadwal Mendatang',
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
            ->assertDontSee('Jadwal Lama Rahasia')
            ->assertDontSee('Jadwal Nonaktif Rahasia');

        $this->get(route('public.faq'))
            ->assertOk()
            ->assertDontSee('FAQ Nonaktif Rahasia');
    }

    public function test_public_registration_uses_existing_participant_and_membership_architecture(): void
    {
        $group = Group::factory()->create(['name' => 'Tahsin Dewasa A']);

        $response = $this->postJson(route('public.registration.store'), [
            'full_name' => 'Ahmad Pendaftar',
            'gender' => ParticipantGender::Male->value,
            'phone' => '081234567890',
            'address' => 'Dekat Masjid Ummuh',
            'group_id' => $group->id,
            'consent' => '1',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.registration.participant_name', 'Ahmad Pendaftar')
            ->assertJsonPath('data.registration.group_name', 'Tahsin Dewasa A');

        $participant = Participant::query()->where('phone', '081234567890')->firstOrFail();
        $participantCode = $response->json('data.registration.participant_code');

        $this->assertMatchesRegularExpression('/^HAQ-[0-9A-Z]+-[A-F0-9]{12}$/', $participantCode);
        $this->assertDatabaseHas('participants', [
            'id' => $participant->id,
            'status' => UserStatus::Active->value,
        ]);
        $this->assertDatabaseHas('group_members', [
            'participant_id' => $participant->id,
            'group_id' => $group->id,
            'status' => UserStatus::Active->value,
        ]);
    }

    public function test_public_registration_rejects_duplicate_master_participant(): void
    {
        $group = Group::factory()->create();

        Participant::factory()->create([
            'full_name' => 'Peserta Sudah Ada',
            'gender' => ParticipantGender::Male->value,
            'phone' => '081211111111',
        ]);

        $this->postJson(route('public.registration.store'), [
            'full_name' => 'Peserta Sudah Ada',
            'gender' => ParticipantGender::Male->value,
            'phone' => '081211111111',
            'group_id' => $group->id,
            'consent' => '1',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('full_name');

        $this->assertSame(1, Participant::query()->where('phone', '081211111111')->count());
    }
}
