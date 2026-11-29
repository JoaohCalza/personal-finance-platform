<?php

namespace Tests\Feature;

use App\Services\CoinGeckoService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CoinGeckoServiceTest extends TestCase
{
    public function test_quotes_are_requested_in_brl_with_api_key_and_cached(): void
    {
        config(['services.coingecko.api_key' => 'chave-teste']);
        Http::fake([
            'api.coingecko.com/api/v3/simple/price*' => Http::response([
                'bitcoin' => ['brl' => 334528, 'usd' => 62700.5, 'brl_24h_change' => 1.5],
                'ethereum' => ['brl' => 9239.97],
            ]),
        ]);
        $service = app(CoinGeckoService::class);

        $cotacoes = $service->cotacoes(['ethereum', 'bitcoin', 'bitcoin']);
        $service->cotacoes(['bitcoin', 'ethereum']);

        $this->assertSame([
            'bitcoin' => ['preco' => 334528.0, 'preco_usd' => 62700.5, 'variacao_24h' => 1.5],
            'ethereum' => ['preco' => 9239.97, 'preco_usd' => null, 'variacao_24h' => null],
        ], $cotacoes);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('x-cg-demo-api-key', 'chave-teste')
            && $request['ids'] === 'bitcoin,ethereum'
            && $request['vs_currencies'] === 'brl,usd');
    }

    public function test_unavailable_api_returns_no_quotes_or_history(): void
    {
        Http::fake([
            'api.coingecko.com/api/v3/simple/price*' => Http::response([], 500),
            'api.coingecko.com/api/v3/coins/bitcoin/market_chart*' => Http::response([], 429),
        ]);
        $service = app(CoinGeckoService::class);

        $this->assertSame([], $service->cotacoes(['bitcoin']));
        $this->assertSame([], $service->historico('bitcoin'));
    }

    public function test_history_returns_daily_prices_in_order(): void
    {
        Http::fake([
            'api.coingecko.com/api/v3/coins/bitcoin/market_chart*' => Http::response(['prices' => [[1, 100.5], [2, 101], [3, 99]]]),
        ]);

        $this->assertSame([100.5, 101.0, 99.0], app(CoinGeckoService::class)->historico('bitcoin', 3));
        Http::assertSent(fn (Request $request): bool => $request['vs_currency'] === 'brl' && (int) $request['days'] === 3);
    }
}
