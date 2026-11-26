<?php

namespace Tests\Feature;

use App\Models\Carteira;
use App\Models\Criptomoeda;
use App\Models\OperacaoCripto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'carteira_id' => $carteira->id, 'criptomoeda_id' => $criptomoeda->id, 'tipo' => 'venda',
            'quantidade' => '0.5', 'preco_unitario' => '300000', 'data_operacao' => '2026-11-21',
        ])->assertRedirect(route('operacoes-cripto.index'));

        $operacao = OperacaoCripto::sole();
        $this->assertSame('venda', $operacao->tipo);
        $this->assertSame($carteira->id, $operacao->carteira_id);
        $this->assertNull($operacao->taxas);
        $this->assertSame('2026-11-21', $operacao->data_operacao->format('Y-m-d'));
    }

    public function test_owned_operation_can_be_viewed_edited_updated_and_deleted(): void
    {
        $user = User::factory()->create();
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
}
