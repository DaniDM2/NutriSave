<?php

declare(strict_types=1);

namespace Tests\Feature\Layout;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_keeps_authenticated_nav_links_and_exposes_a_menu_toggle(): void
    {
        $user = User::factory()->create(['name' => 'Ada Lovelace']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Hogar')
            ->assertSee('Perfil')
            ->assertSee('Plan')
            ->assertSee('Ada Lovelace')
            ->assertSee('Cerrar sesión')
            ->assertSee('aria-controls="mobile-nav"', false)
            ->assertSee('Menú');
    }

    public function test_it_uses_tighter_padding_on_the_dashboard_shell(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('px-4 py-8 sm:px-6 sm:py-16', false);
    }

    public function test_it_uses_tighter_padding_on_the_login_card(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('px-4 py-8 sm:px-6 sm:py-16', false)
            ->assertSee('p-5 shadow-sm sm:p-8', false);
    }
}
