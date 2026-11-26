<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Movimentacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovimentacaoControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_must_log_in(): void
    {
        $this->get(route('movimentacoes.index'))->assertRedirect(route('login'));
        $this->post(route('movimentacoes.store'), [])->assertRedirect(route('login'));
    }

    public function test_list_only_displays_owned_transactions_and_escapes_descriptions(): void
    {
        $user = User::factory()->create();
        Movimentacao::factory()->for($user)->create(['descricao' => '<script>alert(1)</script>']);
        Movimentacao::factory()->create(['descricao' => 'Movimentação privada']);

        $this->actingAs($user)->get(route('movimentacoes.index'))
            ->assertOk()
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('Movimentação privada');
    }

    public function test_empty_list_and_create_form_only_offer_owned_categories(): void
    {
        $user = User::factory()->create();
        Categoria::factory()->for($user)->create(['nome' => 'Mercado']);
        Categoria::factory()->create(['nome' => 'Categoria alheia']);
        $this->actingAs($user);

        $this->get(route('movimentacoes.index'))->assertOk()->assertSee('Nenhuma movimentação cadastrada.');
        $this->get(route('movimentacoes.create'))->assertOk()->assertSee('Mercado')->assertDontSee('Categoria alheia');
    }

    public function test_transaction_is_created_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        $categoria = Categoria::factory()->for($user)->create();

        $this->actingAs($user)->post(route('movimentacoes.store'), [
            'categoria_id' => $categoria->id, 'tipo' => 'despesa', 'valor' => '89.90', 'descricao' => 'Mercado',
            'data_movimentacao' => '2026-11-20', 'user_id' => User::factory()->create()->id,
        ])->assertRedirect(route('movimentacoes.index'));

        $movimentacao = Movimentacao::sole();
        $this->assertSame($user->id, $movimentacao->user_id);
        $this->assertSame('89.90', $movimentacao->valor);
        $this->assertSame('2026-11-20', $movimentacao->data_movimentacao->format('Y-m-d'));
    }

    public function test_owned_transaction_can_be_viewed_edited_updated_and_deleted(): void
    {
        $user = User::factory()->create();
        $movimentacao = Movimentacao::factory()->for($user)->create(['descricao' => 'Aluguel', 'valor' => 1500]);
        $this->actingAs($user);

        $this->get(route('movimentacoes.show', $movimentacao))->assertOk()->assertSee('Aluguel')->assertSee('R$ 1.500,00');
        $this->get(route('movimentacoes.edit', $movimentacao))->assertOk()->assertSee('Aluguel');

        $this->put(route('movimentacoes.update', $movimentacao), [
            'categoria_id' => $movimentacao->categoria_id, 'tipo' => 'despesa', 'valor' => '1600', 'descricao' => 'Aluguel novo', 'data_movimentacao' => '2026-11-05',
        ])->assertRedirect(route('movimentacoes.index'));
        $this->assertDatabaseHas('movimentacoes', ['id' => $movimentacao->id, 'descricao' => 'Aluguel novo', 'valor' => 1600]);

        $this->delete(route('movimentacoes.destroy', $movimentacao))->assertRedirect(route('movimentacoes.index'));
        $this->assertModelMissing($movimentacao);
    }

    public function test_users_cannot_access_another_users_transaction(): void
    {
        $movimentacao = Movimentacao::factory()->create(['descricao' => 'Original']);
        $this->actingAs(User::factory()->create());

        $this->get(route('movimentacoes.show', $movimentacao))->assertForbidden();
        $this->get(route('movimentacoes.edit', $movimentacao))->assertForbidden();
        $this->put(route('movimentacoes.update', $movimentacao), ['descricao' => 'Alterada'])->assertForbidden();
        $this->delete(route('movimentacoes.destroy', $movimentacao))->assertForbidden();

        $this->assertDatabaseHas('movimentacoes', ['id' => $movimentacao->id, 'descricao' => 'Original']);
    }

    public function test_transaction_cannot_use_another_users_category(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('movimentacoes.store'), [
            'categoria_id' => Categoria::factory()->create()->id, 'tipo' => 'despesa', 'valor' => '10', 'data_movimentacao' => '2026-11-20',
        ])->assertSessionHasErrors('categoria_id');

        $this->assertDatabaseCount('movimentacoes', 0);
    }

    public function test_transaction_fields_are_validated(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('movimentacoes.store'), [])->assertSessionHasErrors(['categoria_id', 'tipo', 'valor', 'data_movimentacao']);
        $this->post(route('movimentacoes.store'), [
            'tipo' => 'transferencia', 'valor' => '-5', 'descricao' => str_repeat('a', 256), 'data_movimentacao' => 'ontem',
        ])->assertSessionHasErrors(['tipo', 'valor', 'descricao', 'data_movimentacao']);

        $this->assertDatabaseCount('movimentacoes', 0);
    }
}
