<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\ResumoDiario;
use App\Services\ResumoFinanceiroService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('resumo:enviar-diario')]
#[Description('Envia por e-mail o resumo financeiro do dia anterior aos usuários que optaram por recebê-lo')]
class EnviarResumoDiario extends Command
{
    public function handle(ResumoFinanceiroService $resumoFinanceiro): int
    {
        $ontem = today()->subDay();
        $enviados = 0;

        User::where('receber_resumo_diario', true)
            ->each(function (User $user) use ($resumoFinanceiro, $ontem, &$enviados): void {
                $user->notify(new ResumoDiario($ontem, [
                    'ontem' => $resumoFinanceiro->movimentacoes($user, $ontem, $ontem),
                    'mes' => $resumoFinanceiro->movimentacoes($user, $ontem->copy()->startOfMonth(), $ontem),
                    'saldo_disponivel' => $resumoFinanceiro->saldoDisponivel($user),
                    'cripto' => $resumoFinanceiro->carteiraCripto($user),
                    'lucro_realizado' => $resumoFinanceiro->lucroRealizado($user, $ontem->copy()->startOfMonth(), $ontem),
                    'renda_fixa' => $resumoFinanceiro->rendaFixa($user),
                ]));
                $enviados++;
            });

        $this->info("{$enviados} resumo(s) enviado(s).");

        return self::SUCCESS;
    }
}
