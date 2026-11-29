<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * Simula as APIs do CoinGecko e do Banco Central.
     *
     * @param  array<string, array{brl: float, brl_24h_change?: float}>  $cotacoes  indexadas pelo api_id
     * @param  list<float>  $historico  preços diários devolvidos para qualquer moeda
     * @param  list<array{data: string, valor: string}>  $cdiDiario  registros da série 12 do SGS
     */
    protected function fakeApisExternas(array $cotacoes = [], array $historico = [], array $cdiDiario = []): void
    {
        Http::fake([
            'api.coingecko.com/api/v3/simple/price*' => Http::response($cotacoes),
            'api.coingecko.com/api/v3/coins/*/market_chart*' => Http::response([
                'prices' => array_map(fn (float $preco, int $dia): array => [$dia * 86400000, $preco], $historico, array_keys($historico)),
            ]),
            'api.bcb.gov.br/dados/serie/bcdata.sgs.12/*' => Http::response($cdiDiario),
            'api.bcb.gov.br/dados/serie/bcdata.sgs.4389/*' => Http::response([['data' => '27/11/2026', 'valor' => '13.65']]),
            'api.bcb.gov.br/dados/serie/bcdata.sgs.432/*' => Http::response([['data' => '27/11/2026', 'valor' => '13.75']]),
        ]);
    }
}
