<?php

namespace App\Services;

use App\Models\AtivoCarteira;
use App\Models\InvestimentoRendaFixa;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Reúne os números financeiros de um usuário: movimentações do período,
 * posições em criptomoedas com cotação atual e aplicações de renda fixa.
 */
class ResumoFinanceiroService
{
    public function __construct(
        private CoinGeckoService $coinGecko,
        private RendaFixaService $rendaFixa,
        private PosicaoCriptoService $posicaoCripto,
    ) {}

    /**
     * Lucro ou prejuízo realizado nas vendas de criptomoedas: total e no período.
     *
     * @return array{total: float, periodo: float}
     */
    public function lucroRealizado(User $user, CarbonInterface $inicio, CarbonInterface $fim): array
    {
        return [
            'total' => $this->posicaoCripto->lucroRealizado($user),
            'periodo' => $this->posicaoCripto->lucroRealizado($user, $inicio, $fim),
        ];
    }

    /**
     * @return array{receitas: float, despesas: float, saldo: float}
     */
    public function movimentacoes(User $user, CarbonInterface $inicio, CarbonInterface $fim): array
    {
        $totais = $user->movimentacoes()
            ->whereDate('data_movimentacao', '>=', $inicio->toDateString())
            ->whereDate('data_movimentacao', '<=', $fim->toDateString())
            ->selectRaw('tipo, sum(valor) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        $receitas = round((float) ($totais['receita'] ?? 0), 2);
        $despesas = round((float) ($totais['despesa'] ?? 0), 2);

        return ['receitas' => $receitas, 'despesas' => $despesas, 'saldo' => round($receitas - $despesas, 2)];
    }

    /**
     * Saldo disponível: todas as receitas menos todas as despesas registradas.
     */
    public function saldoDisponivel(User $user): float
    {
        $totais = $user->movimentacoes()
            ->selectRaw('tipo, sum(valor) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        return round((float) ($totais['receita'] ?? 0) - (float) ($totais['despesa'] ?? 0), 2);
    }

    /**
     * Posições em criptomoedas com cotação atual.
     *
     * Em USD, os valores em reais (preço médio e valor investido) são convertidos pela
     * taxa implícita na cotação de cada moeda (preço em BRL / preço em USD).
     *
     * @param  'brl'|'usd'  $moeda
     * @return array{moeda: string, posicoes: list<array{ativo: AtivoCarteira, quantidade: float, preco_medio: float|null, valor_investido: float|null, preco_atual: float|null, variacao_24h: float|null, valor_atual: float|null, resultado: float|null, resultado_percentual: float|null}>, valor_investido: float|null, valor_atual: float|null, resultado: float|null, resultado_percentual: float|null}
     */
    public function carteiraCripto(User $user, string $moeda = 'brl'): array
    {
        $ativos = AtivoCarteira::whereRelation('carteira', 'user_id', $user->id)
            ->with(['carteira', 'criptomoeda'])
            ->get()
            ->sortBy(fn (AtivoCarteira $ativo): string => $ativo->carteira->nome.'|'.$ativo->criptomoeda->nome)
            ->values();

        $cotacoes = $this->coinGecko->cotacoes($ativos->pluck('criptomoeda.api_id')->all());
        $posicoes = [];
        $totalInvestido = 0.0;
        $totalAtual = 0.0;
        $investidoCompleto = true;
        $atualCompleto = true;

        foreach ($ativos as $ativo) {
            $cotacao = $cotacoes[$ativo->criptomoeda->api_id] ?? null;
            $taxaConversao = $this->taxaConversao($cotacao, $moeda);
            $precoAtual = $moeda === 'usd' ? ($cotacao['preco_usd'] ?? null) : ($cotacao['preco'] ?? null);

            $quantidade = (float) $ativo->quantidade;
            $precoMedio = $taxaConversao !== null ? (float) $ativo->preco_medio / $taxaConversao : null;
            $valorInvestido = $precoMedio !== null ? round($quantidade * $precoMedio, 2) : null;
            $valorAtual = $precoAtual !== null ? round($quantidade * $precoAtual, 2) : null;
            $resultado = $valorAtual !== null && $valorInvestido !== null ? round($valorAtual - $valorInvestido, 2) : null;

            $valorInvestido !== null ? $totalInvestido += $valorInvestido : $investidoCompleto = false;
            $valorAtual !== null ? $totalAtual += $valorAtual : $atualCompleto = false;

            $posicoes[] = [
                'ativo' => $ativo,
                'quantidade' => $quantidade,
                'preco_medio' => $precoMedio !== null ? round($precoMedio, 2) : null,
                'valor_investido' => $valorInvestido,
                'preco_atual' => $precoAtual,
                'variacao_24h' => $cotacao['variacao_24h'] ?? null,
                'valor_atual' => $valorAtual,
                'resultado' => $resultado,
                'resultado_percentual' => $resultado !== null && $valorInvestido > 0 ? round($resultado / $valorInvestido * 100, 2) : null,
            ];
        }

        $totalInvestido = $investidoCompleto ? round($totalInvestido, 2) : null;
        $totalAtual = $atualCompleto ? round($totalAtual, 2) : null;
        $totalResultado = $totalAtual !== null && $totalInvestido !== null ? round($totalAtual - $totalInvestido, 2) : null;

        return [
            'moeda' => $moeda,
            'posicoes' => $posicoes,
            'valor_investido' => $totalInvestido,
            'valor_atual' => $totalAtual,
            'resultado' => $totalResultado,
            'resultado_percentual' => $totalResultado !== null && $totalInvestido > 0 ? round($totalResultado / $totalInvestido * 100, 2) : null,
        ];
    }

    /**
     * Quantos reais valem uma unidade da moeda de exibição.
     *
     * @param  array{preco: float, preco_usd: float|null, variacao_24h: float|null}|null  $cotacao
     */
    private function taxaConversao(?array $cotacao, string $moeda): ?float
    {
        if ($moeda === 'brl') {
            return 1.0;
        }

        if ($cotacao === null || empty($cotacao['preco_usd'])) {
            return null;
        }

        return $cotacao['preco'] / $cotacao['preco_usd'];
    }

    /**
     * @return array{investimentos: list<array{investimento: InvestimentoRendaFixa, valor_atual: float|null, rendimento: float|null, rendimento_percentual: float|null, valor_vencimento: float|null}>, valor_aplicado: float, valor_atual: float|null, rendimento: float|null, rendimento_percentual: float|null}
     */
    public function rendaFixa(User $user): array
    {
        $aplicado = 0.0;
        $atual = 0.0;
        $investimentos = [];

        $aplicacoes = $user->investimentosRendaFixa()->orderByDesc('data_aplicacao')->orderByDesc('id')->get();

        foreach ($aplicacoes as $investimento) {
            $valorAplicado = (float) $investimento->valor_aplicado;
            $valorAtual = $this->rendaFixa->valorAtual($investimento);
            $rendimento = $valorAtual !== null ? round($valorAtual - $valorAplicado, 2) : null;

            $aplicado += $valorAplicado;
            $atual = $valorAtual !== null && $atual !== null ? $atual + $valorAtual : null;

            $investimentos[] = [
                'investimento' => $investimento,
                'valor_atual' => $valorAtual,
                'rendimento' => $rendimento,
                'rendimento_percentual' => $rendimento !== null && $valorAplicado > 0 ? round($rendimento / $valorAplicado * 100, 2) : null,
                'valor_vencimento' => $this->rendaFixa->valorNoVencimento($investimento),
            ];
        }

        $atual = $atual !== null ? round($atual, 2) : null;
        $rendimentoTotal = $atual !== null ? round($atual - $aplicado, 2) : null;

        return [
            'investimentos' => $investimentos,
            'valor_aplicado' => round($aplicado, 2),
            'valor_atual' => $atual,
            'rendimento' => $rendimentoTotal,
            'rendimento_percentual' => $rendimentoTotal !== null && $aplicado > 0 ? round($rendimentoTotal / $aplicado * 100, 2) : null,
        ];
    }
}
