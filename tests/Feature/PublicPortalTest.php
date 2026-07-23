<?php

namespace Tests\Feature;

use App\Enums\FaqStatus;
use App\Enums\MemberGender;
use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Faq;
use App\Models\Group;
use App\Models\MemberProfile;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\User;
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

    public function test_public_registration_creates_user_and_assigns_it_to_halaqoh(): void
    {
        $group = Group::factory()->create(['name' => 'Tahsin Dewasa A']);
        Role::factory()->create([
            'code' => RoleCode::Member->value,
            'name' => RoleCode::Member->label(),
            'status' => UserStatus::Active->value,
        ]);

        $response = $this->postJson(route('public.registration.store'), [
            'full_name' => 'Ahmad Pendaftar',
            'gender' => MemberGender::Male->value,
            'phone' => '081234567890',
            'address' => 'Dekat Masjid Ummuh',
            'group_id' => $group->id,
            'consent' => '1',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.registration.user_name', 'Ahmad Pendaftar')
            ->assertJsonPath('data.registration.group_name', 'Tahsin Dewasa A');

        $member = User::query()
            ->where('name', 'Ahmad Pendaftar')
            ->whereHas('role', fn ($query) => $query->where('code', RoleCode::Member->value))
            ->firstOrFail();
        $memberProfile = $member->memberProfiles()->firstOrFail();

        $this->assertNull($response->json('data.registration.participant_code'));
        $this->assertDatabaseHas('users', [
            'id' => $member->id,
            'status' => UserStatus::Active->value,
        ]);
        $this->assertDatabaseHas('participants', [
            'id' => $memberProfile->id,
            'status' => UserStatus::Active->value,
        ]);
        $this->assertDatabaseHas('participant_teacher_user', [
            'participant_id' => $memberProfile->id,
            'user_id' => $member->id,
            'status' => UserStatus::Active->value,
        ]);
        $this->assertDatabaseHas('group_members', [
            'participant_id' => $memberProfile->id,
            'group_id' => $group->id,
            'status' => UserStatus::Active->value,
        ]);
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
            'gender' => MemberGender::Male->value,
            'phone' => '081211111111',
            'group_id' => $group->id,
            'consent' => '1',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('full_name');

        $this->assertSame(1, MemberProfile::query()->where('phone', '081211111111')->count());
    }
}
