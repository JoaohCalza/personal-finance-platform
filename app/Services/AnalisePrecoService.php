<?php

namespace App\Services;

/**
 * Algoritmo de análise de preços (RF15) baseado em indicadores técnicos clássicos
 * calculados sobre a série de preços diários:
 *
 * - Médias móveis simples de 7 e 30 dias (MM7 e MM30);
 * - Índice de Força Relativa (IFR/RSI) de 14 dias;
 * - Volatilidade: desvio padrão dos retornos diários dos últimos 30 dias;
 * - Variação percentual em 7 e 30 dias.
 *
 * Tendência: "alta" quando preço > MM7 > MM30, "baixa" quando preço < MM7 < MM30,
 * "lateral" nos demais casos.
 */
class AnalisePrecoService
{
    public const DIAS_MINIMOS = 31;

    /**
     * @param  list<float>  $precos  preços diários do mais antigo para o mais recente
     * @return array{preco_atual: float, media_movel_7: float, media_movel_30: float, rsi_14: float, volatilidade_30: float, variacao_7: float, variacao_30: float, tendencia: string, sinal_rsi: string, resumo: string}|null
     */
    public function analisar(array $precos): ?array
    {
        if (count($precos) < self::DIAS_MINIMOS) {
            return null;
        }

        $precoAtual = end($precos);
        $mediaMovel7 = $this->mediaMovel($precos, 7);
        $mediaMovel30 = $this->mediaMovel($precos, 30);
        $rsi = $this->rsi($precos, 14);
        $tendencia = $this->tendencia($precoAtual, $mediaMovel7, $mediaMovel30);
        $sinalRsi = match (true) {
            $rsi >= 70 => 'sobrecomprado',
            $rsi <= 30 => 'sobrevendido',
            default => 'neutro',
        };

        return [
            'preco_atual' => $precoAtual,
            'media_movel_7' => $mediaMovel7,
            'media_movel_30' => $mediaMovel30,
            'rsi_14' => $rsi,
            'volatilidade_30' => $this->volatilidade($precos, 30),
            'variacao_7' => $this->variacao($precos, 7),
            'variacao_30' => $this->variacao($precos, 30),
            'tendencia' => $tendencia,
            'sinal_rsi' => $sinalRsi,
            'resumo' => $this->resumo($tendencia, $sinalRsi),
        ];
    }

    /** @param list<float> $precos */
    private function mediaMovel(array $precos, int $periodo): float
    {
        $janela = array_slice($precos, -$periodo);

        return array_sum($janela) / count($janela);
    }

    /**
     * IFR de Wilder: média de ganhos / média de perdas nos últimos N períodos.
     *
     * @param  list<float>  $precos
     */
    private function rsi(array $precos, int $periodo): float
    {
        $janela = array_slice($precos, -($periodo + 1));
        $ganhos = 0.0;
        $perdas = 0.0;

        for ($i = 1; $i < count($janela); $i++) {
            $diferenca = $janela[$i] - $janela[$i - 1];
            $diferenca >= 0 ? $ganhos += $diferenca : $perdas -= $diferenca;
        }

        if ($perdas == 0.0) {
            return $ganhos == 0.0 ? 50.0 : 100.0;
        }

        $forcaRelativa = ($ganhos / $periodo) / ($perdas / $periodo);

        return 100 - (100 / (1 + $forcaRelativa));
    }

    /**
     * Desvio padrão dos retornos diários, em %.
     *
     * @param  list<float>  $precos
     */
    private function volatilidade(array $precos, int $periodo): float
    {
        $janela = array_slice($precos, -($periodo + 1));
        $retornos = [];

        for ($i = 1; $i < count($janela); $i++) {
            $retornos[] = $janela[$i - 1] > 0 ? ($janela[$i] / $janela[$i - 1] - 1) * 100 : 0.0;
        }

        $media = array_sum($retornos) / count($retornos);
        $variancia = array_sum(array_map(fn (float $retorno): float => ($retorno - $media) ** 2, $retornos)) / count($retornos);

        return sqrt($variancia);
    }

    /** @param list<float> $precos */
    private function variacao(array $precos, int $dias): float
    {
        $anterior = $precos[count($precos) - 1 - $dias];

        return $anterior > 0 ? (end($precos) / $anterior - 1) * 100 : 0.0;
    }

    private function tendencia(float $preco, float $mediaMovel7, float $mediaMovel30): string
    {
        return match (true) {
            $preco > $mediaMovel7 && $mediaMovel7 > $mediaMovel30 => 'alta',
            $preco < $mediaMovel7 && $mediaMovel7 < $mediaMovel30 => 'baixa',
            default => 'lateral',
        };
    }

    private function resumo(string $tendencia, string $sinalRsi): string
    {
        $textoTendencia = match ($tendencia) {
            'alta' => 'O preço está acima das médias de 7 e 30 dias, indicando tendência de alta.',
            'baixa' => 'O preço está abaixo das médias de 7 e 30 dias, indicando tendência de baixa.',
            default => 'O preço oscila entre as médias de 7 e 30 dias, sem tendência definida.',
        };

        $textoRsi = match ($sinalRsi) {
            'sobrecomprado' => ' O IFR acima de 70 sugere que o ativo está sobrecomprado e pode corrigir.',
            'sobrevendido' => ' O IFR abaixo de 30 sugere que o ativo está sobrevendido e pode recuperar.',
            default => '',
        };

        return $textoTendencia.$textoRsi;
    }
}
