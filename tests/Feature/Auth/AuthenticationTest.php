<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk');
    }

    public function test_active_user_can_authenticate(): void
    {
        $user = User::factory()
            ->withRole(RoleCode::SuperAdmin)
            ->create([
                'email' => 'admin@simaq.test',
                'password' => 'password',
            ]);

        $response = $this->post(route('login.store'), [
            'email' => 'admin@simaq.test',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
    }

    public function test_invalid_password_is_rejected(): void
    {
        User::factory()
            ->withRole(RoleCode::SuperAdmin)
            ->create([
                'email' => 'admin@simaq.test',
                'password' => 'password',
            ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'admin@simaq.test',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    public function test_inactive_user_cannot_authenticate(): void
    {
        User::factory()
            ->inactive()
            ->withRole(RoleCode::SuperAdmin)
            ->create([
                'email' => 'inactive@simaq.test',
                'password' => 'password',
            ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'inactive@simaq.test',
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()
            ->withRole(RoleCode::SuperAdmin)
            ->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }
}
