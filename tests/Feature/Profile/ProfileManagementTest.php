<?php

namespace Tests\Feature\Profile;

use App\Enums\RoleCode;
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
}
