<?php

namespace App\Console\Commands;

use App\Models\Alerta;
use App\Notifications\AlertaPrecoAtingido;
use App\Services\CoinGeckoService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('alertas:verificar')]
#[Description('Compara os alertas ativos com a cotação atual e notifica os usuários por e-mail')]
class VerificarAlertas extends Command
{
    public function handle(CoinGeckoService $coinGecko): int
    {
        $alertas = Alerta::where('ativo', true)->with(['criptomoeda', 'user'])->get();

        if ($alertas->isEmpty()) {
            $this->info('Nenhum alerta ativo.');

            return self::SUCCESS;
        }

        $cotacoes = $coinGecko->cotacoes($alertas->pluck('criptomoeda.api_id')->all());
        $disparados = 0;

        foreach ($alertas as $alerta) {
            $preco = $cotacoes[$alerta->criptomoeda->api_id]['preco'] ?? null;

            if ($preco === null || ! $this->foiAtingido($alerta, $preco)) {
                continue;
            }

            $alerta->update(['ativo' => false, 'disparado_em' => now()]);
            $alerta->user->notify(new AlertaPrecoAtingido($alerta, $preco));
            $disparados++;
        }

        $this->info("{$disparados} alerta(s) disparado(s).");

        return self::SUCCESS;
    }

    private function foiAtingido(Alerta $alerta, float $preco): bool
    {
        return $alerta->tipo === 'acima'
            ? $preco >= (float) $alerta->valor_alvo
            : $preco <= (float) $alerta->valor_alvo;
    }
}
