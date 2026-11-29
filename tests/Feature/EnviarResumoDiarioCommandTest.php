<?php

namespace Tests\Feature;

use App\Models\Movimentacao;
use App\Models\User;
use App\Notifications\ResumoDiario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EnviarResumoDiarioCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_of_previous_day_is_sent_only_to_users_who_opted_in(): void
    {
        $this->travelTo('2026-11-21 08:00:00');
        $this->fakeApisExternas();
        $inscrito = User::factory()->create(['receber_resumo_diario' => true]);
        $naoInscrito = User::factory()->create(['receber_resumo_diario' => false]);
        Movimentacao::factory()->for($inscrito)->create(['tipo' => 'receita', 'valor' => 300, 'data_movimentacao' => '2026-11-20']);
        Movimentacao::factory()->for($inscrito)->create(['tipo' => 'despesa', 'valor' => 50, 'data_movimentacao' => '2026-11-03']);
        Movimentacao::factory()->for($inscrito)->create(['tipo' => 'despesa', 'valor' => 70, 'data_movimentacao' => '2026-11-21']);
        Notification::fake();

        $this->artisan('resumo:enviar-diario')->expectsOutput('1 resumo(s) enviado(s).')->assertSuccessful();

        Notification::assertSentTo($inscrito, ResumoDiario::class, function (ResumoDiario $notificacao): bool {
            return $notificacao->data->toDateString() === '2026-11-20'
                && $notificacao->resumo['ontem'] === ['receitas' => 300.0, 'despesas' => 0.0, 'saldo' => 300.0]
                && $notificacao->resumo['mes'] === ['receitas' => 300.0, 'despesas' => 50.0, 'saldo' => 250.0];
        });
        Notification::assertNotSentTo($naoInscrito, ResumoDiario::class);
    }

    public function test_summary_email_renders_movements_and_investments(): void
    {
        $this->travelTo('2026-11-21 08:00:00');
        $this->fakeApisExternas();
        $user = User::factory()->create(['name' => 'Maria']);
        Movimentacao::factory()->for($user)->create(['tipo' => 'receita', 'valor' => 1234.5, 'data_movimentacao' => '2026-11-20']);

        Notification::fake();

        $this->artisan('resumo:enviar-diario')->assertSuccessful();

        $html = '';
        Notification::assertSentTo($user, ResumoDiario::class, function (ResumoDiario $notificacao) use ($user, &$html): bool {
            $html = (string) $notificacao->toMail($user)->render();

            return true;
        });
        $this->assertStringContainsString('Olá, Maria!', $html);
        $this->assertStringContainsString('Movimentações de 20/11/2026', $html);
        $this->assertStringContainsString('R$ 1.234,50', $html);
        $this->assertStringContainsString('Lucro realizado em vendas:', $html);
    }
}
