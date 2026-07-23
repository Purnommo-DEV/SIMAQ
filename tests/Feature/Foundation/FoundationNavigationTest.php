<?php

namespace Tests\Feature\Foundation;

use App\Enums\RoleCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_public_home(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('HAQU')
            ->assertSee('Daftar Sekarang');
    }

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_dashboard(): void
    {
        $user = User::factory()
            ->withRole(RoleCode::SuperAdmin)
            ->create(['name' => 'Admin SIMAQ']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Admin SIMAQ');
    }
}
