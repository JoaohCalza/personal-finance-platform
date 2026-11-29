<?php

namespace Tests\Feature;

use App\Models\InvestimentoRendaFixa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvestimentoRendaFixaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_must_log_in(): void
    {
        $this->get(route('investimentos-renda-fixa.index'))->assertRedirect(route('login'));
        $this->post(route('investimentos-renda-fixa.store'), [])->assertRedirect(route('login'));
    }

    public function test_list_only_displays_owned_investments(): void
    {
        $this->fakeApisExternas();
        $user = User::factory()->create();
        InvestimentoRendaFixa::factory()->for($user)->create(['valor_aplicado' => 1234.56]);
        InvestimentoRendaFixa::factory()->create(['valor_aplicado' => 9876.54]);

        $this->actingAs($user)->get(route('investimentos-renda-fixa.index'))
            ->assertOk()
            ->assertSee('R$ 1.234,56')
            ->assertDontSee('R$ 9.876,54');
    }

    public function test_empty_list_and_create_form_are_available(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('investimentos-renda-fixa.index'))->assertOk()->assertSee('Nenhum investimento cadastrado.');
        $this->get(route('investimentos-renda-fixa.create'))->assertOk()->assertSee('Criar investimento')->assertSee('Tesouro Direto');
    }

    public function test_investment_is_created_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('investimentos-renda-fixa.store'), [
            'tipo' => 'tesouro_direto', 'indexador' => 'prefixado', 'valor_aplicado' => '5000', 'data_aplicacao' => '2026-11-01', 'user_id' => User::factory()->create()->id,
        ])->assertRedirect(route('investimentos-renda-fixa.index'));

        $investimento = InvestimentoRendaFixa::sole();
        $this->assertSame($user->id, $investimento->user_id);
        $this->assertSame('tesouro_direto', $investimento->tipo);
        $this->assertNull($investimento->taxa);
        $this->assertNull($investimento->data_vencimento);
    }

    public function test_owned_investment_can_be_viewed_edited_updated_and_deleted(): void
    {
        $user = User::factory()->create();
        $this->fakeApisExternas();
        $investimento = InvestimentoRendaFixa::factory()->for($user)->create(['tipo' => 'lci']);
        $this->actingAs($user);

        $this->get(route('investimentos-renda-fixa.show', $investimento))->assertOk()->assertSee('LCI');
        $this->get(route('investimentos-renda-fixa.edit', $investimento))->assertOk()->assertSee('LCI');

        $this->put(route('investimentos-renda-fixa.update', $investimento), [
            'tipo' => 'cdb', 'indexador' => 'cdi', 'valor_aplicado' => '1000', 'taxa' => '12.5', 'data_aplicacao' => '2026-01-01', 'data_vencimento' => '2027-01-01',
        ])->assertRedirect(route('investimentos-renda-fixa.index'));
        $this->assertDatabaseHas('investimentos_renda_fixa', ['id' => $investimento->id, 'tipo' => 'cdb', 'indexador' => 'cdi', 'taxa' => 12.5]);

        $this->delete(route('investimentos-renda-fixa.destroy', $investimento))->assertRedirect(route('investimentos-renda-fixa.index'));
        $this->assertModelMissing($investimento);
    }

    public function test_users_cannot_access_another_users_investment(): void
    {
        $investimento = InvestimentoRendaFixa::factory()->create(['tipo' => 'cdb']);
        $this->actingAs(User::factory()->create());

        $this->get(route('investimentos-renda-fixa.show', $investimento))->assertForbidden();
        $this->get(route('investimentos-renda-fixa.edit', $investimento))->assertForbidden();
        $this->put(route('investimentos-renda-fixa.update', $investimento), ['tipo' => 'lca'])->assertForbidden();
        $this->delete(route('investimentos-renda-fixa.destroy', $investimento))->assertForbidden();

        $this->assertDatabaseHas('investimentos_renda_fixa', ['id' => $investimento->id, 'tipo' => 'cdb']);
    }

    public function test_investment_fields_are_validated(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('investimentos-renda-fixa.store'), [])->assertSessionHasErrors(['tipo', 'indexador', 'valor_aplicado', 'data_aplicacao']);
        $this->post(route('investimentos-renda-fixa.store'), [
            'tipo' => 'poupanca', 'indexador' => 'ipca', 'valor_aplicado' => '0', 'taxa' => '-1', 'data_aplicacao' => '2026-11-01', 'data_vencimento' => '2026-10-01',
        ])->assertSessionHasErrors(['tipo', 'indexador', 'valor_aplicado', 'taxa', 'data_vencimento']);

        $this->assertDatabaseCount('investimentos_renda_fixa', 0);
    }

    public function test_list_shows_totals_yield_and_projection_at_maturity(): void
    {
        $this->travelTo('2027-01-01');
        $this->fakeApisExternas();
        $user = User::factory()->create();
        InvestimentoRendaFixa::factory()->for($user)->create([
            'tipo' => 'cdb', 'indexador' => 'prefixado', 'valor_aplicado' => 1000, 'taxa' => 10,
            'data_aplicacao' => '2026-01-01', 'data_vencimento' => '2028-01-01',
        ]);

        $this->actingAs($user)->get(route('investimentos-renda-fixa.index'))
            ->assertOk()
            ->assertSeeInOrder(['Total aplicado', 'R$ 1.000,00', 'Valor atual (estimado)', 'R$ 1.100,00', 'Rendimento até hoje', '+R$ 100,00', '+10,00%'])
            ->assertSeeInOrder(['10% a.a.', 'R$ 1.000,00', 'R$ 1.100,00', '+R$ 100,00', 'R$ 1.210,00', '01/01/2026', 'até 01/01/2028']);
    }
}
