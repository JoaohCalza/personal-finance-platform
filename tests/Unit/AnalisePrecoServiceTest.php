<?php

namespace Tests\Unit;

use App\Services\AnalisePrecoService;
use PHPUnit\Framework\TestCase;

class AnalisePrecoServiceTest extends TestCase
{
    public function test_steadily_rising_prices_indicate_an_overbought_uptrend(): void
    {
        $precos = array_map(fn (int $dia): float => 100.0 + $dia, range(0, 39));

        $analise = (new AnalisePrecoService)->analisar($precos);

        $this->assertSame('alta', $analise['tendencia']);
        $this->assertSame('sobrecomprado', $analise['sinal_rsi']);
        $this->assertSame(100.0, $analise['rsi_14']);
        $this->assertSame(139.0, $analise['preco_atual']);
        $this->assertSame(136.0, $analise['media_movel_7']);
        $this->assertSame(124.5, $analise['media_movel_30']);
        $this->assertEqualsWithDelta((139 / 132 - 1) * 100, $analise['variacao_7'], 0.0001);
        $this->assertEqualsWithDelta((139 / 109 - 1) * 100, $analise['variacao_30'], 0.0001);
    }

    public function test_steadily_falling_prices_indicate_an_oversold_downtrend(): void
    {
        $precos = array_map(fn (int $dia): float => 200.0 - $dia, range(0, 39));

        $analise = (new AnalisePrecoService)->analisar($precos);

        $this->assertSame('baixa', $analise['tendencia']);
        $this->assertSame('sobrevendido', $analise['sinal_rsi']);
        $this->assertSame(0.0, $analise['rsi_14']);
    }

    public function test_rebound_below_long_average_is_sideways_and_rsi_reflects_recent_losses(): void
    {
        $precos = [...array_fill(0, 30, 120.0), ...array_fill(0, 9, 100.0), 105.0];

        $analise = (new AnalisePrecoService)->analisar($precos);

        $this->assertSame('lateral', $analise['tendencia']);
        $this->assertSame('sobrevendido', $analise['sinal_rsi']);
        $this->assertEqualsWithDelta(20.0, $analise['rsi_14'], 0.0001);
    }

    public function test_alternating_prices_have_neutral_rsi_and_high_volatility(): void
    {
        $precos = array_map(fn (int $dia): float => $dia % 2 === 0 ? 100.0 : 110.0, range(0, 39));

        $analise = (new AnalisePrecoService)->analisar($precos);

        $this->assertSame('neutro', $analise['sinal_rsi']);
        $this->assertEqualsWithDelta(50.0, $analise['rsi_14'], 0.0001);
        $this->assertGreaterThan(9.0, $analise['volatilidade_30']);
    }

    public function test_history_shorter_than_minimum_is_not_analysed(): void
    {
        $this->assertNull((new AnalisePrecoService)->analisar(array_fill(0, AnalisePrecoService::DIAS_MINIMOS - 1, 100.0)));
    }
}
