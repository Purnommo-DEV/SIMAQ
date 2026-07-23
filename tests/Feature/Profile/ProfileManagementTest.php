<?php

namespace Tests\Feature\Profile;

use App\Enums\RoleCode;
use App\Enums\UserStatus;
use App\Models\Participant;
use App\Models\ParticipantAccountLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_profile(): void
    {
        $user = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Profile');
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->withRole(RoleCode::Admin)->create();

        $this->actingAs($user)
            ->putJson(route('profile.update'), [
                'name' => 'Nama Profile Baru',
                'username' => 'profile_baru',
                'email' => 'profile-baru@simaq.test',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.username', 'profile_baru');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'username' => 'profile_baru',
            'email' => 'profile-baru@simaq.test',
        ]);
    }

    public function test_user_can_update_password(): void
    {
        $user = User::factory()->withRole(RoleCode::Admin)->create([
            'password' => 'password-lama',
        ]);

        $this->actingAs($user)
            ->putJson(route('profile.password'), [
                'current_password' => 'password-lama',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue(Hash::check('password-baru', $user->fresh()->password));
    }

    public function test_participant_profile_name_stays_in_sync_with_its_user_account(): void
    {
        $user = User::factory()->withRole(RoleCode::Participant)->create([
            'username' => 'peserta_profile',
            'email' => 'peserta-profile@haqu.test',
        ]);
        $participant = Participant::factory()->create([
            'full_name' => $user->name,
        ]);

        ParticipantAccountLink::query()->create([
            'participant_id' => $participant->id,
            'user_id' => $user->id,
            'assigned_at' => today()->toDateString(),
            'status' => UserStatus::Active->value,
        ]);

        $this->actingAs($user)
            ->putJson(route('profile.update'), [
                'name' => 'Nama Peserta Terbaru',
                'username' => $user->username,
                'email' => $user->email,
            ])
            ->assertOk()
            ->assertJsonPath('data.user.name', 'Nama Peserta Terbaru');

        $this->assertDatabaseHas('participants', [
            'id' => $participant->id,
            'full_name' => 'Nama Peserta Terbaru',
        ]);
        $this->assertDatabaseCount('participants', 1);
    }
}
