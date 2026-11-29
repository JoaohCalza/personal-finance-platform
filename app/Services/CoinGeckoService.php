<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Consulta cotações e históricos de preço em BRL na API do CoinGecko.
 *
 * As respostas ficam em cache para evitar requisições desnecessárias (RNF10).
 * Quando a API falha, os métodos retornam vazio em vez de lançar exceção,
 * para que as telas continuem funcionando sem a cotação.
 */
class CoinGeckoService
{
    /**
     * @param  array<array-key, mixed>  $apiIds
     * @return array<string, array{preco: float, preco_usd: float|null, variacao_24h: float|null}>
     */
    public function cotacoes(array $apiIds): array
    {
        $apiIds = array_values(array_unique(array_filter($apiIds, fn (mixed $apiId): bool => is_string($apiId) && $apiId !== '')));
        sort($apiIds);

        if ($apiIds === []) {
            return [];
        }

        try {
            return Cache::remember(
                'coingecko:cotacoes:v2:'.md5(implode(',', $apiIds)),
                now()->addMinutes(config('services.coingecko.cache_minutos')),
                fn (): array => $this->buscarCotacoes($apiIds),
            );
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            return [];
        }
    }

    /**
     * Preços diários de fechamento em BRL, do mais antigo para o mais recente.
     *
     * @return list<float>
     */
    public function historico(string $apiId, int $dias = 90): array
    {
        try {
            return Cache::remember(
                "coingecko:historico:{$apiId}:{$dias}",
                now()->addHour(),
                fn (): array => $this->buscarHistorico($apiId, $dias),
            );
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            return [];
        }
    }

    /**
     * @param  list<string>  $apiIds
     * @return array<string, array{preco: float, preco_usd: float|null, variacao_24h: float|null}>
     */
    private function buscarCotacoes(array $apiIds): array
    {
        $dados = $this->client()->get('/simple/price', [
            'ids' => implode(',', $apiIds),
            'vs_currencies' => 'brl,usd',
            'include_24hr_change' => 'true',
        ])->throw()->json();

        $cotacoes = [];

        foreach ($dados as $apiId => $valores) {
            if (! isset($valores['brl'])) {
                continue;
            }

            $cotacoes[$apiId] = [
                'preco' => (float) $valores['brl'],
                'preco_usd' => isset($valores['usd']) ? (float) $valores['usd'] : null,
                'variacao_24h' => isset($valores['brl_24h_change']) ? (float) $valores['brl_24h_change'] : null,
            ];
        }

        return $cotacoes;
    }

    /** @return list<float> */
    private function buscarHistorico(string $apiId, int $dias): array
    {
        $dados = $this->client()->get('/coins/'.rawurlencode($apiId).'/market_chart', [
            'vs_currency' => 'brl',
            'days' => $dias,
            'interval' => 'daily',
        ])->throw()->json();

        return array_values(array_map(fn (array $ponto): float => (float) $ponto[1], $dados['prices'] ?? []));
    }

    private function client(): PendingRequest
    {
        $client = Http::baseUrl(config('services.coingecko.base_url'))
            ->acceptJson()
            ->timeout(10)
            ->retry(2, 500, throw: false);

        if (filled(config('services.coingecko.api_key'))) {
            $client->withHeaders(['x-cg-demo-api-key' => config('services.coingecko.api_key')]);
        }

        return $client;
    }
}
