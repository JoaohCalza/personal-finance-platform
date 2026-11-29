<?php

namespace App\Notifications;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResumoDiario extends Notification
{
    use Queueable;

    /**
     * @param  array{ontem: array{receitas: float, despesas: float, saldo: float}, mes: array{receitas: float, despesas: float, saldo: float}, saldo_disponivel: float, cripto: array{posicoes: list<array<string, mixed>>, valor_investido: float, valor_atual: float|null, resultado: float|null, resultado_percentual: float|null}, renda_fixa: array{valor_aplicado: float, valor_atual: float|null, rendimento: float|null, rendimento_percentual: float|null, investimentos: list<array<string, mixed>>}, lucro_realizado: array{total: float, periodo: float}}  $resumo
     */
    public function __construct(public CarbonInterface $data, public array $resumo) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Seu resumo financeiro de '.$this->data->format('d/m/Y'))
            ->markdown('mail.resumo-diario', [
                'nome' => $notifiable->name,
                'data' => $this->data,
                'resumo' => $this->resumo,
            ]);
    }
}
