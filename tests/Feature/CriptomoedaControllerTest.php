<?php

namespace Tests\Feature;

use App\Models\Criptomoeda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CriptomoedaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_must_log_in(): void
    {
        $this->get(route('criptomoedas.index'))->assertRedirect(route('login'));
        $this->post(route('criptomoedas.store'), [])->assertRedirect(route('login'));
    }

    public function test_any_user_can_list_and_view_cryptocurrencies_with_escaped_names(): void
    {
        $this->fakeApisExternas();
        $criptomoeda = Criptomoeda::factory()->create(['nome' => '<script>alert(1)</script>']);
        $this->actingAs(User::factory()->create());

        $this->get(route('criptomoedas.index'))->assertOk()
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee(route('criptomoedas.create'));
        $this->get(route('criptomoedas.show', $criptomoeda))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_empty_list_is_displayed(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('criptomoedas.index'))->assertOk()->assertSee('Nenhuma criptomoeda cadastrada.');
    }

    public function test_non_admin_cannot_create_edit_update_or_delete_cryptocurrencies(): void
    {
        $criptomoeda = Criptomoeda::factory()->create(['nome' => 'Bitcoin']);
        $this->actingAs(User::factory()->create());

        $this->get(route('criptomoedas.create'))->assertForbidden();
        $this->post(route('criptomoedas.store'), ['nome' => 'Ethereum', 'simbolo' => 'ETH', 'api_id' => 'ethereum'])->assertForbidden();
        $this->get(route('criptomoedas.edit', $criptomoeda))->assertForbidden();
        $this->put(route('criptomoedas.update', $criptomoeda), ['nome' => 'Alterada', 'simbolo' => 'ALT', 'api_id' => 'alt'])->assertForbidden();
        $this->delete(route('criptomoedas.destroy', $criptomoeda))->assertForbidden();

        $this->assertDatabaseCount('criptomoedas', 1);
        $this->assertDatabaseHas('criptomoedas', ['id' => $criptomoeda->id, 'nome' => 'Bitcoin']);
    }

    public function test_admin_can_create_edit_update_and_delete_cryptocurrencies(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get(route('criptomoedas.create'))->assertOk()->assertSee('Criar criptomoeda');
        $this->post(route('criptomoedas.store'), ['nome' => 'Bitcoin', 'simbolo' => 'BTC', 'api_id' => 'bitcoin'])
            ->assertRedirect(route('criptomoedas.index'));
        $criptomoeda = Criptomoeda::where('api_id', 'bitcoin')->firstOrFail();
        $this->assertSame('BTC', $criptomoeda->simbolo);

        $this->get(route('criptomoedas.edit', $criptomoeda))->assertOk()->assertSee('Bitcoin');
        $this->put(route('criptomoedas.update', $criptomoeda), ['nome' => 'Bitcoin', 'simbolo' => 'XBT', 'api_id' => 'bitcoin'])
            ->assertRedirect(route('criptomoedas.index'));
        $this->assertDatabaseHas('criptomoedas', ['id' => $criptomoeda->id, 'simbolo' => 'XBT']);

        $this->delete(route('criptomoedas.destroy', $criptomoeda))->assertRedirect(route('criptomoedas.index'));
        $this->assertModelMissing($criptomoeda);
    }

    public function test_fields_are_required_and_api_id_must_be_unique(): void
    {
        Criptomoeda::factory()->create(['api_id' => 'bitcoin']);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->post(route('criptomoedas.store'), [])->assertSessionHasErrors(['nome', 'simbolo', 'api_id']);
        $this->post(route('criptomoedas.store'), ['nome' => 'Bitcoin', 'simbolo' => str_repeat('A', 21), 'api_id' => 'bitcoin'])
            ->assertSessionHasErrors(['simbolo', 'api_id']);

        $this->assertDatabaseCount('criptomoedas', 1);
    }

    public function test_show_displays_current_quote_and_price_analysis(): void
    {
        $this->fakeApisExternas(
            cotacoes: ['bitcoin' => ['brl' => 139, 'brl_24h_change' => -1.25]],
            historico: array_map(fn (int $dia): float => 100.0 + $dia, range(0, 39)),
        );
        $criptomoeda = Criptomoeda::factory()->create(['api_id' => 'bitcoin']);

        $this->actingAs(User::factory()->create())->get(route('criptomoedas.show', $criptomoeda))
            ->assertOk()
            ->assertSee('R$ 139,00')
            ->assertSee('-1,25%')
            ->assertSee('Tendência de alta')
            ->assertSee('IFR sobrecomprado');
    }

    public function test_show_explains_when_price_history_is_unavailable(): void
    {
        $this->fakeApisExternas();
        $criptomoeda = Criptomoeda::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('criptomoedas.show', $criptomoeda))
            ->assertOk()
            ->assertSee('Histórico de preços indisponível no momento.');
    }
}
