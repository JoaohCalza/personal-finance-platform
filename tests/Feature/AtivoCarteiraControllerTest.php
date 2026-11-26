<?php

namespace Tests\Feature;

use App\Models\AtivoCarteira;
use App\Models\Carteira;
use App\Models\Criptomoeda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AtivoCarteiraControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_must_log_in(): void
    {
        $this->get(route('ativos-carteira.index'))->assertRedirect(route('login'));
        $this->post(route('ativos-carteira.store'), [])->assertRedirect(route('login'));
    }

    public function test_list_only_displays_assets_from_owned_wallets_and_escapes_names(): void
    {
        $user = User::factory()->create();
        AtivoCarteira::factory()->for(Carteira::factory()->for($user)->state(['nome' => '<script>alert(1)</script>']))->create();
        AtivoCarteira::factory()->for(Carteira::factory()->state(['nome' => 'Carteira alheia']))->create();

        $this->actingAs($user)->get(route('ativos-carteira.index'))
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

        $this->get(route('ativos-carteira.index'))->assertOk()->assertSee('Nenhum ativo cadastrado.');
        $this->get(route('ativos-carteira.create'))->assertOk()->assertSee('Binance')->assertDontSee('Carteira alheia');
    }

    public function test_asset_is_created_in_owned_wallet(): void
    {
        $user = User::factory()->create();
        $carteira = Carteira::factory()->for($user)->create();
        $criptomoeda = Criptomoeda::factory()->create();

        $this->actingAs($user)->post(route('ativos-carteira.store'), [
            'carteira_id' => $carteira->id, 'criptomoeda_id' => $criptomoeda->id, 'quantidade' => '0.12345678', 'preco_medio' => '350000.00',
        ])->assertRedirect(route('ativos-carteira.index'));

        $ativo = AtivoCarteira::sole();
        $this->assertSame($carteira->id, $ativo->carteira_id);
        $this->assertSame('0.12345678', $ativo->quantidade);
        $this->assertSame('350000.00', $ativo->preco_medio);
    }

    public function test_owned_asset_can_be_viewed_edited_updated_and_deleted(): void
    {
        $user = User::factory()->create();
        $ativo = AtivoCarteira::factory()->for(Carteira::factory()->for($user))->create(['quantidade' => 1.5]);
        $this->actingAs($user);

        $this->get(route('ativos-carteira.show', $ativo))->assertOk()->assertSee('1,5');
        $this->get(route('ativos-carteira.edit', $ativo))->assertOk()->assertSee($ativo->criptomoeda->nome);

        $this->put(route('ativos-carteira.update', $ativo), [
            'carteira_id' => $ativo->carteira_id, 'criptomoeda_id' => $ativo->criptomoeda_id, 'quantidade' => '2', 'preco_medio' => '10',
        ])->assertRedirect(route('ativos-carteira.index'));
        $this->assertDatabaseHas('ativos_carteira', ['id' => $ativo->id, 'quantidade' => 2, 'preco_medio' => 10]);

        $this->delete(route('ativos-carteira.destroy', $ativo))->assertRedirect(route('ativos-carteira.index'));
        $this->assertModelMissing($ativo);
    }

    public function test_users_cannot_access_assets_in_another_users_wallet(): void
    {
        $ativo = AtivoCarteira::factory()->create(['quantidade' => 1]);
        $this->actingAs(User::factory()->create());

        $this->get(route('ativos-carteira.show', $ativo))->assertForbidden();
        $this->get(route('ativos-carteira.edit', $ativo))->assertForbidden();
        $this->put(route('ativos-carteira.update', $ativo), ['quantidade' => '5'])->assertForbidden();
        $this->delete(route('ativos-carteira.destroy', $ativo))->assertForbidden();

        $this->assertDatabaseHas('ativos_carteira', ['id' => $ativo->id, 'quantidade' => 1]);
    }

    public function test_asset_cannot_be_added_or_moved_to_another_users_wallet(): void
    {
        $user = User::factory()->create();
        $ativo = AtivoCarteira::factory()->for(Carteira::factory()->for($user))->create();
        $carteiraAlheia = Carteira::factory()->create();
        $this->actingAs($user);

        $dados = ['carteira_id' => $carteiraAlheia->id, 'criptomoeda_id' => $ativo->criptomoeda_id, 'quantidade' => '1', 'preco_medio' => '1'];
        $this->post(route('ativos-carteira.store'), $dados)->assertSessionHasErrors('carteira_id');
        $this->put(route('ativos-carteira.update', $ativo), $dados)->assertSessionHasErrors('carteira_id');

        $this->assertDatabaseCount('ativos_carteira', 1);
        $this->assertDatabaseHas('ativos_carteira', ['id' => $ativo->id, 'carteira_id' => $ativo->carteira_id]);
    }

    public function test_asset_fields_are_validated(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('ativos-carteira.store'), [])->assertSessionHasErrors(['carteira_id', 'criptomoeda_id', 'quantidade', 'preco_medio']);
        $this->post(route('ativos-carteira.store'), ['criptomoeda_id' => 999, 'quantidade' => '0', 'preco_medio' => '-1'])
            ->assertSessionHasErrors(['criptomoeda_id', 'quantidade', 'preco_medio']);
        $this->post(route('ativos-carteira.store'), ['quantidade' => '0.123456789'])->assertSessionHasErrors('quantidade');

        $this->assertDatabaseCount('ativos_carteira', 0);
    }
}
