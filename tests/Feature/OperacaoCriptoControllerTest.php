<?php

namespace Tests\Feature;

use App\Models\AtivoCarteira;
use App\Models\Carteira;
use App\Models\Criptomoeda;
use App\Models\OperacaoCripto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Js;
use Tests\TestCase;

class OperacaoCriptoControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_must_log_in(): void
    {
        $this->get(route('operacoes-cripto.index'))->assertRedirect(route('login'));
        $this->post(route('operacoes-cripto.store'), [])->assertRedirect(route('login'));
    }

    public function test_list_only_displays_operations_from_owned_wallets_and_escapes_names(): void
    {
        $user = User::factory()->create();
        OperacaoCripto::factory()->for(Carteira::factory()->for($user)->state(['nome' => '<script>alert(1)</script>']))->create();
        OperacaoCripto::factory()->for(Carteira::factory()->state(['nome' => 'Carteira alheia']))->create();

        $this->actingAs($user)->get(route('operacoes-cripto.index'))
            ->assertOk()
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('Carteira alheia');
    }

    public function test_empty_list_and_create_form_only_offer_owned_wallets(): void
    {
        $user = User::factory()->create();
        Carteira::factory()->for($user)->create(['nome' => 'Binance']);
        Carteira::factory()->create(['nome' => 'Carteira alheia']);
        $this->actingAs($user);

        $this->get(route('operacoes-cripto.index'))->assertOk()->assertSee('Nenhuma operação cadastrada.');
        $this->get(route('operacoes-cripto.create'))->assertOk()->assertSee('Binance')->assertDontSee('Carteira alheia');
    }

    public function test_operation_is_created_in_owned_wallet(): void
    {
        $user = User::factory()->create();
        $carteira = Carteira::factory()->for($user)->create();
        $criptomoeda = Criptomoeda::factory()->create();

        $this->actingAs($user)->post(route('operacoes-cripto.store'), [
            'carteira_id' => $carteira->id, 'criptomoeda_id' => $criptomoeda->id, 'tipo' => 'compra',
            'quantidade' => '0.5', 'preco_unitario' => '300000', 'data_operacao' => '2026-11-21',
        ])->assertRedirect(route('operacoes-cripto.index'));

        $operacao = OperacaoCripto::sole();
        $this->assertSame('compra', $operacao->tipo);
        $this->assertSame($carteira->id, $operacao->carteira_id);
        $this->assertNull($operacao->taxas);
        $this->assertSame('2026-11-21', $operacao->data_operacao->format('Y-m-d'));
    }

    public function test_owned_operation_can_be_viewed_edited_updated_and_deleted(): void
    {
        $user = User::factory()->create();
        $this->fakeApisExternas();
        $operacao = OperacaoCripto::factory()->for(Carteira::factory()->for($user))->create(['preco_unitario' => 1000]);
        $this->actingAs($user);

        $this->get(route('operacoes-cripto.show', $operacao))->assertOk()->assertSee('R$ 1.000,00');
        $this->get(route('operacoes-cripto.edit', $operacao))->assertOk()->assertSee($operacao->criptomoeda->nome);

        $this->put(route('operacoes-cripto.update', $operacao), [
            'carteira_id' => $operacao->carteira_id, 'criptomoeda_id' => $operacao->criptomoeda_id, 'tipo' => 'compra',
            'quantidade' => '1', 'preco_unitario' => '2000', 'taxas' => '5', 'data_operacao' => '2026-11-21',
        ])->assertRedirect(route('operacoes-cripto.index'));
        $this->assertDatabaseHas('operacoes_cripto', ['id' => $operacao->id, 'preco_unitario' => 2000, 'taxas' => 5]);

        $this->delete(route('operacoes-cripto.destroy', $operacao))->assertRedirect(route('operacoes-cripto.index'));
        $this->assertModelMissing($operacao);
    }

    public function test_users_cannot_access_operations_in_another_users_wallet(): void
    {
        $operacao = OperacaoCripto::factory()->create(['preco_unitario' => 1000]);
        $this->actingAs(User::factory()->create());

        $this->get(route('operacoes-cripto.show', $operacao))->assertForbidden();
        $this->get(route('operacoes-cripto.edit', $operacao))->assertForbidden();
        $this->put(route('operacoes-cripto.update', $operacao), ['preco_unitario' => '1'])->assertForbidden();
        $this->delete(route('operacoes-cripto.destroy', $operacao))->assertForbidden();

        $this->assertDatabaseHas('operacoes_cripto', ['id' => $operacao->id, 'preco_unitario' => 1000]);
    }

    public function test_operation_cannot_use_another_users_wallet(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('operacoes-cripto.store'), [
            'carteira_id' => Carteira::factory()->create()->id, 'criptomoeda_id' => Criptomoeda::factory()->create()->id,
            'tipo' => 'compra', 'quantidade' => '1', 'preco_unitario' => '1', 'data_operacao' => '2026-11-21',
        ])->assertSessionHasErrors('carteira_id');

        $this->assertDatabaseCount('operacoes_cripto', 0);
    }

    public function test_operation_fields_are_validated(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('operacoes-cripto.store'), [])
            ->assertSessionHasErrors(['carteira_id', 'criptomoeda_id', 'tipo', 'quantidade', 'preco_unitario', 'data_operacao']);
        $this->post(route('operacoes-cripto.store'), [
            'tipo' => 'troca', 'quantidade' => '-1', 'preco_unitario' => '-1', 'taxas' => '-1', 'data_operacao' => 'amanhã',
        ])->assertSessionHasErrors(['tipo', 'quantidade', 'preco_unitario', 'taxas', 'data_operacao']);

        $this->assertDatabaseCount('operacoes_cripto', 0);
    }

    public function test_position_quantity_and_average_price_follow_purchases_and_sales(): void
    {
        $user = User::factory()->create();
        $carteira = Carteira::factory()->for($user)->create();
        $criptomoeda = Criptomoeda::factory()->create();
        $this->actingAs($user);
        $operacao = fn (string $tipo, string $quantidade, string $preco, string $taxas, string $data): array => [
            'carteira_id' => $carteira->id, 'criptomoeda_id' => $criptomoeda->id, 'tipo' => $tipo,
            'quantidade' => $quantidade, 'preco_unitario' => $preco, 'taxas' => $taxas, 'data_operacao' => $data,
        ];

        $this->post(route('operacoes-cripto.store'), $operacao('compra', '2', '100', '10', '2026-11-01'));
        $this->post(route('operacoes-cripto.store'), $operacao('compra', '2', '200', '0', '2026-11-02'));
        $this->post(route('operacoes-cripto.store'), $operacao('venda', '1', '500', '0', '2026-11-03'));

        $ativo = AtivoCarteira::sole();
        $this->assertSame([$carteira->id, $criptomoeda->id], [$ativo->carteira_id, $ativo->criptomoeda_id]);
        $this->assertSame('3.00000000', $ativo->quantidade);
        $this->assertSame('152.50', $ativo->preco_medio);
    }

    public function test_sale_larger_than_available_quantity_is_rejected(): void
    {
        $user = User::factory()->create();
        $compra = OperacaoCripto::factory()->for(Carteira::factory()->for($user))->create(['tipo' => 'compra', 'quantidade' => 1]);

        $this->actingAs($user)->post(route('operacoes-cripto.store'), [
            'carteira_id' => $compra->carteira_id, 'criptomoeda_id' => $compra->criptomoeda_id, 'tipo' => 'venda',
            'quantidade' => '1.5', 'preco_unitario' => '100', 'data_operacao' => '2026-11-21',
        ])->assertSessionHasErrors('quantidade');

        $this->assertDatabaseCount('operacoes_cripto', 1);
    }

    public function test_moving_or_deleting_operations_recalculates_affected_positions(): void
    {
        $user = User::factory()->create();
        $carteiraOrigem = Carteira::factory()->for($user)->create();
        $carteiraDestino = Carteira::factory()->for($user)->create();
        $criptomoeda = Criptomoeda::factory()->create();
        $this->actingAs($user);
        $dados = [
            'carteira_id' => $carteiraOrigem->id, 'criptomoeda_id' => $criptomoeda->id, 'tipo' => 'compra',
            'quantidade' => '1', 'preco_unitario' => '100', 'data_operacao' => '2026-11-01',
        ];
        $this->post(route('operacoes-cripto.store'), $dados);
        $operacao = OperacaoCripto::sole();

        $this->put(route('operacoes-cripto.update', $operacao), [...$dados, 'carteira_id' => $carteiraDestino->id]);

        $this->assertSame($carteiraDestino->id, AtivoCarteira::sole()->carteira_id);

        $this->delete(route('operacoes-cripto.destroy', $operacao));

        $this->assertDatabaseCount('ativos_carteira', 0);
    }

    public function test_create_form_offers_current_quote_as_suggested_unit_price(): void
    {
        $this->fakeApisExternas(cotacoes: ['bitcoin' => ['brl' => 334528.456]]);
        $bitcoin = Criptomoeda::factory()->create(['api_id' => 'bitcoin']);
        Criptomoeda::factory()->create(['api_id' => 'sem-cotacao']);

        $this->actingAs(User::factory()->create())->get(route('operacoes-cripto.create'))
            ->assertOk()
            ->assertSee('Preço atual:')
            ->assertSee('Usar preço atual')
            ->assertSee((string) Js::from([$bitcoin->id => 334528.46]), false);
    }

    public function test_sale_shows_realized_result_against_average_price(): void
    {
        $user = User::factory()->create();
        $carteira = Carteira::factory()->for($user)->create();
        $criptomoeda = Criptomoeda::factory()->create();
        OperacaoCripto::factory()->for($carteira)->for($criptomoeda)->create([
            'tipo' => 'compra', 'quantidade' => 2, 'preco_unitario' => 100, 'taxas' => 10, 'data_operacao' => '2026-11-01',
        ]);
        $venda = OperacaoCripto::factory()->for($carteira)->for($criptomoeda)->create([
            'tipo' => 'venda', 'quantidade' => 1, 'preco_unitario' => 200, 'taxas' => 5, 'data_operacao' => '2026-11-02',
        ]);
        $this->actingAs($user);

        $this->get(route('operacoes-cripto.index'))->assertOk()->assertSeeInOrder(['Resultado da venda', '+R$ 90,00', '+85,71%']);
        $this->get(route('operacoes-cripto.show', $venda))->assertOk()
            ->assertSeeInOrder(['Resultado da venda', '+R$ 90,00', '+85,71%'])
            ->assertSee('Custo pelo preço médio: R$ 105,00');
    }
}
