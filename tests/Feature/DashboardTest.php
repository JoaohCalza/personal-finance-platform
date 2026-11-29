<?php

namespace Tests\Feature;

use App\Models\AtivoCarteira;
use App\Models\Carteira;
use App\Models\Criptomoeda;
use App\Models\InvestimentoRendaFixa;
use App\Models\Movimentacao;
use App\Models\OperacaoCripto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $this->fakeApisExternas();
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_dashboard_does_not_show_starter_kit_links(): void
    {
        $this->fakeApisExternas();
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee('livewire-starter-kit');
        $response->assertDontSee('laravel.com/docs/starter-kits');
    }

    public function test_dashboard_summarizes_current_month_and_crypto_result_for_the_user_only(): void
    {
        $this->travelTo('2026-11-20 12:00:00');
        $this->fakeApisExternas(cotacoes: ['bitcoin' => ['brl' => 300000, 'brl_24h_change' => 2.5]]);
        $user = User::factory()->create();
        Movimentacao::factory()->for($user)->create(['tipo' => 'receita', 'valor' => 5000, 'data_movimentacao' => '2026-11-05']);
        Movimentacao::factory()->for($user)->create(['tipo' => 'despesa', 'valor' => 1200.5, 'data_movimentacao' => '2026-11-10']);
        Movimentacao::factory()->for($user)->create(['tipo' => 'despesa', 'valor' => 999, 'data_movimentacao' => '2026-10-31']);
        Movimentacao::factory()->create(['tipo' => 'receita', 'valor' => 777, 'data_movimentacao' => '2026-11-05']);
        AtivoCarteira::factory()
            ->for(Carteira::factory()->for($user))
            ->for(Criptomoeda::factory()->state(['api_id' => 'bitcoin', 'simbolo' => 'BTC']))
            ->create(['quantidade' => 0.5, 'preco_medio' => 200000]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Receitas do mês', 'R$ 5.000,00', 'Despesas do mês', 'R$ 1.200,50', 'Saldo do mês', 'R$ 3.799,50'])
            ->assertSeeInOrder(['Saldo disponível total:', 'R$ 2.800,50'])
            ->assertSeeInOrder(['Investido', 'R$ 100.000,00', 'Valor atual', 'R$ 150.000,00', 'Resultado', '+R$ 50.000,00', '+50,00%'])
            ->assertSee('+2,50%')
            ->assertSee('13,65%')
            ->assertDontSee('R$ 777,00');
    }

    public function test_dashboard_shows_realized_profit_for_the_month_and_overall(): void
    {
        $this->travelTo('2026-11-20 12:00:00');
        $this->fakeApisExternas();
        $user = User::factory()->create();
        $carteira = Carteira::factory()->for($user)->create();
        $criptomoeda = Criptomoeda::factory()->create();
        $operacao = fn (string $tipo, int $preco, string $data): array => [
            'tipo' => $tipo, 'quantidade' => 1, 'preco_unitario' => $preco, 'taxas' => 0, 'data_operacao' => $data,
        ];
        OperacaoCripto::factory()->for($carteira)->for($criptomoeda)->createMany([
            $operacao('compra', 100, '2026-10-01'),
            $operacao('compra', 100, '2026-10-01'),
            $operacao('venda', 130, '2026-10-15'),
            $operacao('venda', 90, '2026-11-10'),
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Lucro realizado no mês', '−R$ 10,00', 'Lucro realizado total', '+R$ 20,00']);
    }

    public function test_dashboard_lists_fixed_income_with_estimated_value_and_yield(): void
    {
        $this->travelTo('2027-01-01');
        $this->fakeApisExternas();
        $user = User::factory()->create();
        InvestimentoRendaFixa::factory()->for($user)->create([
            'tipo' => 'lci', 'indexador' => 'prefixado', 'valor_aplicado' => 2000, 'taxa' => 10,
            'data_aplicacao' => '2026-01-01', 'data_vencimento' => null,
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Renda fixa', 'Aplicado', 'R$ 2.000,00', 'Valor atual (estimado)', 'R$ 2.200,00', 'Rendimento', '+R$ 200,00', '+10,00%', 'LCI', '10% a.a.']);
    }
}
