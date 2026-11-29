<?php

namespace App\Notifications;

use App\Models\Alerta;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AlertaPrecoAtingido extends Notification
{
    use Queueable;

    public function __construct(public Alerta $alerta, public float $precoAtual) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Alerta de preço: {$this->alerta->criptomoeda->simbolo}")
            ->greeting("Olá, {$notifiable->name}!")
            ->line($this->mensagem())
            ->action('Ver criptomoeda', route('criptomoedas.show', $this->alerta->criptomoeda))
            ->line('Este alerta foi desativado. Você pode reativá-lo na tela de alertas.');
    }

    /**
     * @return array{alerta_id: int, criptomoeda_id: int, preco_atual: float, mensagem: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'alerta_id' => $this->alerta->id,
            'criptomoeda_id' => $this->alerta->criptomoeda_id,
            'preco_atual' => $this->precoAtual,
            'mensagem' => $this->mensagem(),
        ];
    }

    private function mensagem(): string
    {
        $direcao = $this->alerta->tipo === 'acima' ? 'subiu para' : 'caiu para';

        return sprintf(
            '%s %s R$ %s (alvo: R$ %s).',
            $this->alerta->criptomoeda->nome,
            $direcao,
            number_format($this->precoAtual, 2, ',', '.'),
            number_format((float) $this->alerta->valor_alvo, 2, ',', '.'),
        );
    }
}
