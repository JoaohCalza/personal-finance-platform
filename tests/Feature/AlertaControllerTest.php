<?php

namespace Tests\Feature;

use App\Models\Alerta;
use App\Models\Criptomoeda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_must_log_in(): void
    {
        $this->get(route('alertas.index'))->assertRedirect(route('login'));
        $this->post(route('alertas.store'), [])->assertRedirect(route('login'));
    }

    public function test_list_only_displays_owned_alerts_and_escapes_names(): void
    {
        $user = User::factory()->create();
        Alerta::factory()->for($user)->for(Criptomoeda::factory()->state(['nome' => '<script>alert(1)</script>']))->create();
        Alerta::factory()->for(Criptomoeda::factory()->state(['nome' => 'Moeda alheia']))->create();

        $this->actingAs($user)->get(route('alertas.index'))
            ->assertOk()
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('Moeda alheia');
    }

    public function test_empty_list_and_create_form_are_available(): void
    {
        Criptomoeda::factory()->create(['nome' => 'Bitcoin']);
        $this->actingAs(User::factory()->create());

        $this->get(route('alertas.index'))->assertOk()->assertSee('Nenhum alerta cadastrado.');
        $this->get(route('alertas.create'))->assertOk()->assertSee('Criar alerta')->assertSee('Bitcoin');
    }

    public function test_alert_is_created_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        $criptomoeda = Criptomoeda::factory()->create();

        $this->actingAs($user)->post(route('alertas.store'), [
            'criptomoeda_id' => $criptomoeda->id, 'tipo' => 'abaixo', 'valor_alvo' => '250000.50', 'user_id' => User::factory()->create()->id,
        ])->assertRedirect(route('alertas.index'));

        $this->assertDatabaseHas('alertas', [
            'user_id' => $user->id, 'criptomoeda_id' => $criptomoeda->id, 'tipo' => 'abaixo', 'valor_alvo' => 250000.50, 'ativo' => false,
        ]);
    }

    public function test_owned_alert_can_be_viewed_edited_updated_and_deleted(): void
    {
        $user = User::factory()->create();
        $alerta = Alerta::factory()->for($user)->create(['valor_alvo' => 100]);
        $this->actingAs($user);

        $this->get(route('alertas.show', $alerta))->assertOk()->assertSee('R$ 100,00');
        $this->get(route('alertas.edit', $alerta))->assertOk()->assertSee($alerta->criptomoeda->nome);

        $this->put(route('alertas.update', $alerta), [
            'criptomoeda_id' => $alerta->criptomoeda_id, 'tipo' => 'acima', 'valor_alvo' => '200', 'ativo' => '1',
        ])->assertRedirect(route('alertas.index'));
        $this->assertDatabaseHas('alertas', ['id' => $alerta->id, 'valor_alvo' => 200, 'ativo' => true, 'user_id' => $user->id]);

        $this->delete(route('alertas.destroy', $alerta))->assertRedirect(route('alertas.index'));
        $this->assertModelMissing($alerta);
    }

    public function test_users_cannot_access_another_users_alert(): void
    {
        $alerta = Alerta::factory()->create(['valor_alvo' => 100]);
        $this->actingAs(User::factory()->create());

        $this->get(route('alertas.show', $alerta))->assertForbidden();
        $this->get(route('alertas.edit', $alerta))->assertForbidden();
        $this->put(route('alertas.update', $alerta), ['criptomoeda_id' => $alerta->criptomoeda_id, 'tipo' => 'acima', 'valor_alvo' => '1'])->assertForbidden();
        $this->delete(route('alertas.destroy', $alerta))->assertForbidden();

        $this->assertDatabaseHas('alertas', ['id' => $alerta->id, 'valor_alvo' => 100]);
    }

    public function test_alert_fields_are_validated(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('alertas.store'), [])->assertSessionHasErrors(['criptomoeda_id', 'tipo', 'valor_alvo']);
        $this->post(route('alertas.store'), ['criptomoeda_id' => 999, 'tipo' => 'igual', 'valor_alvo' => '0'])
            ->assertSessionHasErrors(['criptomoeda_id', 'tipo', 'valor_alvo']);
        $this->post(route('alertas.store'), ['criptomoeda_id' => Criptomoeda::factory()->create()->id, 'tipo' => 'acima', 'valor_alvo' => '10.123'])
            ->assertSessionHasErrors('valor_alvo');

        $this->assertDatabaseCount('alertas', 0);
    }
}
