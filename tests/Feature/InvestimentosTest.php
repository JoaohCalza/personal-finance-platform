<?php

namespace Tests\Feature;

use App\Models\AtivoCarteira;
use App\Models\Carteira;
use App\Models\Criptomoeda;
use App\Models\InvestimentoRendaFixa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvestimentosTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_must_log_in(): void
    {
        $this->get(route('investimentos.index'))->assertRedirect(route('login'));
    }

    public function test_positions_show_invested_current_value_and_result_for_owned_wallets_only(): void
    {
        $this->travelTo('2026-11-20');
        $this->fakeApisExternas(cotacoes: ['ethereum' => ['brl' => 8000]]);
        $user = User::factory()->create();
        $ethereum = Criptomoeda::factory()->create(['nome' => 'Ethereum', 'simbolo' => 'ETH', 'api_id' => 'ethereum']);
        AtivoCarteira::factory()->for(Carteira::factory()->for($user)->state(['nome' => 'Binance']))->for($ethereum)
            ->create(['quantidade' => 2, 'preco_medio' => 10000]);
        AtivoCarteira::factory()->for(Carteira::factory()->state(['nome' => 'Carteira alheia']))->for($ethereum)->create();
        InvestimentoRendaFixa::factory()->for($user)->create([
            'indexador' => 'prefixado', 'valor_aplicado' => 1000, 'taxa' => null, 'data_aplicacao' => '2026-11-01',
        ]);

        $this->actingAs($user)->get(route('investimentos.index'))
            ->assertOk()
            ->assertSeeInOrder(['Binance', 'Ethereum (ETH)', '2', 'R$ 10.000,00', 'R$ 20.000,00', 'R$ 8.000,00', 'R$ 16.000,00', '−R$ 4.000,00', '-20,00%'])
            ->assertSee('R$ 1.000,00')
            ->assertDontSee('Carteira alheia');
    }

    public function test_unavailable_quote_is_reported_instead_of_a_value(): void
    {
        $this->fakeApisExternas();
        $user = User::factory()->create();
        AtivoCarteira::factory()->for(Carteira::factory()->for($user))->create();

        $this->actingAs($user)->get(route('investimentos.index'))
            ->assertOk()
            ->assertSee('Indisponível');
    }

    public function test_positions_cannot_be_edited_manually(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/ativos-carteira/create')->assertNotFound();
        $this->post('/ativos-carteira', [])->assertNotFound();
    }

    public function test_positions_can_be_shown_in_dollars_and_choice_is_remembered(): void
    {
        $this->fakeApisExternas(cotacoes: ['ethereum' => ['brl' => 10000, 'usd' => 2000]]);
        $user = User::factory()->create();
        AtivoCarteira::factory()
            ->for(Carteira::factory()->for($user))
            ->for(Criptomoeda::factory()->state(['api_id' => 'ethereum']))
            ->create(['quantidade' => 2, 'preco_medio' => 12500]);
        $this->actingAs($user);

        $this->get(route('investimentos.index', ['moeda' => 'usd']))
            ->assertOk()
            ->assertSeeInOrder(['US$ 2.500,00', 'US$ 5.000,00', 'US$ 2.000,00', 'US$ 4.000,00', '−US$ 1.000,00', '-20,00%']);

        $this->get(route('dashboard'))->assertOk()->assertSee('US$ 4.000,00')->assertSee('R$ 20.000,00');

        $this->get(route('investimentos.index', ['moeda' => 'brl']))->assertOk()->assertSee('R$ 25.000,00')->assertDontSee('US$ 5.000,00');
    }
}
