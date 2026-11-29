<?php

namespace Tests\Feature;

use App\Models\Alerta;
use App\Models\Criptomoeda;
use App\Notifications\AlertaPrecoAtingido;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class VerificarAlertasCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_reached_alerts_notify_their_owner_and_are_deactivated(): void
    {
        $this->freezeTime();
        $this->fakeApisExternas(cotacoes: ['bitcoin' => ['brl' => 300000]]);
        $bitcoin = Criptomoeda::factory()->create(['api_id' => 'bitcoin']);
        $acimaAtingido = Alerta::factory()->for($bitcoin)->create(['tipo' => 'acima', 'valor_alvo' => 300000]);
        $abaixoAtingido = Alerta::factory()->for($bitcoin)->create(['tipo' => 'abaixo', 'valor_alvo' => 310000]);
        $naoAtingido = Alerta::factory()->for($bitcoin)->create(['tipo' => 'acima', 'valor_alvo' => 300000.01]);
        $inativo = Alerta::factory()->for($bitcoin)->create(['tipo' => 'acima', 'valor_alvo' => 1, 'ativo' => false]);
        Notification::fake();

        $this->artisan('alertas:verificar')->expectsOutput('2 alerta(s) disparado(s).')->assertSuccessful();

        Notification::assertSentTo($acimaAtingido->user, AlertaPrecoAtingido::class,
            fn (AlertaPrecoAtingido $notificacao): bool => $notificacao->alerta->is($acimaAtingido) && $notificacao->precoAtual === 300000.0);
        Notification::assertSentTo($abaixoAtingido->user, AlertaPrecoAtingido::class);
        Notification::assertNotSentTo([$naoAtingido->user, $inativo->user], AlertaPrecoAtingido::class);
        $this->assertFalse($acimaAtingido->refresh()->ativo);
        $this->assertSame(now()->toDateTimeString(), $acimaAtingido->disparado_em->toDateTimeString());
        $this->assertTrue($naoAtingido->refresh()->ativo);
    }

    public function test_alert_notification_is_emailed_and_stored_with_message(): void
    {
        $this->fakeApisExternas(cotacoes: ['bitcoin' => ['brl' => 250000]]);
        $alerta = Alerta::factory()->for(Criptomoeda::factory()->state(['nome' => 'Bitcoin', 'api_id' => 'bitcoin']))
            ->create(['tipo' => 'abaixo', 'valor_alvo' => 260000]);

        $this->artisan('alertas:verificar')->assertSuccessful();

        $notificacao = $alerta->user->notifications()->sole();
        $this->assertSame('Bitcoin caiu para R$ 250.000,00 (alvo: R$ 260.000,00).', $notificacao->data['mensagem']);
        $this->assertSame(['mail', 'database'], (new AlertaPrecoAtingido($alerta, 250000))->via($alerta->user));
    }

    public function test_alerts_are_kept_active_when_quotes_are_unavailable(): void
    {
        $this->fakeApisExternas();
        $alerta = Alerta::factory()->create(['tipo' => 'acima', 'valor_alvo' => 1]);
        Notification::fake();

        $this->artisan('alertas:verificar')->expectsOutput('0 alerta(s) disparado(s).')->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertTrue($alerta->refresh()->ativo);
    }
}
