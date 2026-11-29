<?php

namespace App\Services;

use App\Models\InvestimentoRendaFixa;
use Carbon\CarbonInterface;

/**
 * Estima o valor atual (bruto, sem IR) de uma aplicação de renda fixa.
 *
 * - Prefixado: juros compostos pela taxa anual, proporcional aos dias corridos (base 365);
 * - Pós-fixado (% do CDI): acumula o CDI diário publicado pelo Banco Central,
 *   aplicando o percentual contratado sobre cada dia útil.
 *
 * A projeção no vencimento parte do valor atual e supõe, para os pós-fixados,
 * que o CDI anual de hoje se mantém até o vencimento (252 dias úteis por ano).
 */
class RendaFixaService
{
    public function __construct(private BancoCentralService $bancoCentral) {}

    /**
     * @return float|null null quando o CDI não pôde ser consultado
     */
    public function valorAtual(InvestimentoRendaFixa $investimento, ?CarbonInterface $referencia = null): ?float
    {
        $valorAplicado = (float) $investimento->valor_aplicado;
        $fim = ($referencia ?? today())->copy()->startOfDay();

        if ($investimento->data_vencimento !== null && $investimento->data_vencimento->lessThan($fim)) {
            $fim = $investimento->data_vencimento->copy();
        }

        if ($investimento->data_aplicacao->greaterThanOrEqualTo($fim)) {
            return $valorAplicado;
        }

        if ($investimento->indexador === InvestimentoRendaFixa::INDEXADOR_CDI) {
            return $this->valorPosFixadoCdi($investimento, $fim);
        }

        if ($investimento->taxa === null) {
            return $valorAplicado;
        }

        $anos = $investimento->data_aplicacao->diffInDays($fim) / 365;

        return round($valorAplicado * (1 + (float) $investimento->taxa / 100) ** $anos, 2);
    }

    /**
     * @return float|null null sem data de vencimento ou quando o CDI não pôde ser consultado
     */
    public function valorNoVencimento(InvestimentoRendaFixa $investimento, ?CarbonInterface $referencia = null): ?float
    {
        if ($investimento->data_vencimento === null) {
            return null;
        }

        $hoje = ($referencia ?? today())->copy()->startOfDay();

        if ($investimento->data_vencimento->lessThanOrEqualTo($hoje)) {
            return $this->valorAtual($investimento, $hoje);
        }

        $inicio = $investimento->data_aplicacao->greaterThan($hoje) ? $investimento->data_aplicacao : $hoje;
        $valorBase = $this->valorAtual($investimento, $hoje);
        $diasRestantes = $inicio->diffInDays($investimento->data_vencimento);

        if ($valorBase === null) {
            return null;
        }

        if ($investimento->indexador === InvestimentoRendaFixa::INDEXADOR_CDI) {
            $cdiAnual = $this->bancoCentral->cdiAnual();

            if ($cdiAnual === null) {
                return null;
            }

            $cdiDiario = (1 + $cdiAnual / 100) ** (1 / 252) - 1;
            $percentualDoCdi = (float) ($investimento->taxa ?? 100) / 100;
            $diasUteis = $diasRestantes * 252 / 365;

            return round($valorBase * (1 + $cdiDiario * $percentualDoCdi) ** $diasUteis, 2);
        }

        if ($investimento->taxa === null) {
            return $valorBase;
        }

        return round($valorBase * (1 + (float) $investimento->taxa / 100) ** ($diasRestantes / 365), 2);
    }

    private function valorPosFixadoCdi(InvestimentoRendaFixa $investimento, CarbonInterface $fim): ?float
    {
        $cdiDiario = $this->bancoCentral->cdiDiario($investimento->data_aplicacao, $fim->copy()->subDay());

        if ($cdiDiario === null) {
            return null;
        }

        $percentualDoCdi = (float) ($investimento->taxa ?? 100) / 100;
        $fator = 1.0;

        foreach ($cdiDiario as $taxaDia) {
            $fator *= 1 + ($taxaDia / 100) * $percentualDoCdi;
        }

        return round((float) $investimento->valor_aplicado * $fator, 2);
    }
}
