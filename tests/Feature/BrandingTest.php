<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_use_the_application_logo_and_favicons(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<link rel="icon" href="/favicon.svg" type="image/svg+xml">', false)
            ->assertSee('<path d="M36 2v8.5L27.5 2z" />', false);

        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertFileExists(public_path('apple-touch-icon.png'));
    }

    public function test_admin_panel_uses_the_application_favicon(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get('/admin')
            ->assertOk()
            ->assertSee(asset('favicon.svg'), false);
    }

    public function test_login_and_register_pages_are_in_portuguese(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Entre na sua conta')
            ->assertSee('Lembrar de mim')
            ->assertDontSee('Log in to your account');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Crie sua conta')
            ->assertSee('Confirmar senha')
            ->assertDontSee('Create an account');
    }

    public function test_home_page_presents_current_features(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Análise de preço')
            ->assertSee('Resumo diário')
            ->assertSee('receba um e-mail quando o ativo chegar lá');
    }
}
