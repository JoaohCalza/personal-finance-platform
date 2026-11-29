<?php

namespace App\Services;

use App\Models\AtivoCarteira;
use App\Models\OperacaoCripto;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Mantém a posição (quantidade e preço médio) de cada criptomoeda por carteira
 * a partir das operações de compra e venda registradas, e calcula o resultado
 * realizado de cada venda.
 *
 * Preço médio: soma do custo das compras (quantidade x preço + taxas) dividida
 * pela quantidade. Vendas reduzem a quantidade pelo preço médio vigente, sem
 * alterá-lo.
 *
 * Resultado realizado de uma venda: (quantidade x preço de venda - taxas)
 * menos (quantidade x preço médio no momento da venda).
 */
class PosicaoCriptoService
{
    private const QUANTIDADE_MINIMA = 0.00000001;

    public function recalcular(int $carteiraId, int $criptomoedaId): void
    {
        $posicao = $this->processar($this->operacoes($carteiraId, $criptomoedaId));
        $chave = ['carteira_id' => $carteiraId, 'criptomoeda_id' => $criptomoedaId];

        if ($posicao['quantidade'] < self::QUANTIDADE_MINIMA) {
            AtivoCarteira::where($chave)->delete();

            return;
        }

        AtivoCarteira::updateOrCreate($chave, [
            'quantidade' => round($posicao['quantidade'], 8),
            'preco_medio' => round($posicao['custo_total'] / $posicao['quantidade'], 2),
        ]);
    }

    /**
     * Quantidade disponível para venda, desconsiderando opcionalmente uma operação (usada na edição).
     */
    public function quantidadeDisponivel(int $carteiraId, int $criptomoedaId, ?int $ignorarOperacaoId = null): float
    {
        $quantidade = 0.0;

        foreach ($this->operacoes($carteiraId, $criptomoedaId) as $operacao) {
            if ($operacao->id === $ignorarOperacaoId) {
                continue;
            }

            $quantidade += $operacao->tipo === 'compra' ? (float) $operacao->quantidade : -(float) $operacao->quantidade;
        }

        return max(round($quantidade, 8), 0.0);
    }

    /**
     * Resultado realizado de cada venda do usuário, indexado pelo id da operação.
     *
     * @return array<int, array{resultado: float, custo: float, percentual: float|null, data: CarbonInterface}>
     */
    public function resultadosRealizados(User $user): array
    {
        $operacoes = OperacaoCripto::whereRelation('carteira', 'user_id', $user->id)
            ->orderBy('data_operacao')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (OperacaoCripto $operacao): string => $operacao->carteira_id.'-'.$operacao->criptomoeda_id);

        $resultados = [];

        foreach ($operacoes as $operacoesDaPosicao) {
            $resultados += $this->processar($operacoesDaPosicao)['vendas'];
        }

        return $resultados;
    }

    /**
     * Soma do resultado realizado das vendas, opcionalmente dentro de um período.
     */
    public function lucroRealizado(User $user, ?CarbonInterface $inicio = null, ?CarbonInterface $fim = null): float
    {
        $total = 0.0;

        foreach ($this->resultadosRealizados($user) as $venda) {
            if (($inicio !== null && $venda['data']->lessThan($inicio->copy()->startOfDay()))
                || ($fim !== null && $venda['data']->greaterThan($fim->copy()->endOfDay()))) {
                continue;
            }

            $total += $venda['resultado'];
        }

        return round($total, 2);
    }

    /**
     * Percorre as operações de uma posição em ordem cronológica.
     *
     * @param  iterable<OperacaoCripto>  $operacoes
     * @return array{quantidade: float, custo_total: float, vendas: array<int, array{resultado: float, custo: float, percentual: float|null, data: CarbonInterface}>}
     */
    private function processar(iterable $operacoes): array
    {
        $quantidade = 0.0;
        $custoTotal = 0.0;
        $vendas = [];

        foreach ($operacoes as $operacao) {
            $quantidadeOperada = (float) $operacao->quantidade;

            if ($operacao->tipo === 'compra') {
                $custoTotal += $quantidadeOperada * (float) $operacao->preco_unitario + (float) $operacao->taxas;
                $quantidade += $quantidadeOperada;

                continue;
            }

            $quantidadeVendida = min($quantidadeOperada, $quantidade);
            $precoMedio = $quantidade > 0 ? $custoTotal / $quantidade : 0.0;
            $custoVendido = $quantidadeVendida * $precoMedio;
            $valorRecebido = $quantidadeVendida * (float) $operacao->preco_unitario - (float) $operacao->taxas;

            $vendas[$operacao->id] = [
                'resultado' => round($valorRecebido - $custoVendido, 2),
                'custo' => round($custoVendido, 2),
                'percentual' => $custoVendido > 0 ? round(($valorRecebido - $custoVendido) / $custoVendido * 100, 2) : null,
                'data' => $operacao->data_operacao,
            ];

            $custoTotal -= $custoVendido;
            $quantidade -= $quantidadeVendida;
        }

        return ['quantidade' => $quantidade, 'custo_total' => $custoTotal, 'vendas' => $vendas];
    }

    /** @return iterable<OperacaoCripto> */
    private function operacoes(int $carteiraId, int $criptomoedaId): iterable
    {
        return OperacaoCripto::where('carteira_id', $carteiraId)
            ->where('criptomoeda_id', $criptomoedaId)
            ->orderBy('data_operacao')
            ->orderBy('id')
            ->get();
    }
}
