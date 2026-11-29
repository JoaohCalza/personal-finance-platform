<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Consulta séries do Sistema Gerenciador de Séries Temporais (SGS) do Banco Central.
 */
class BancoCentralService
{
    /** Taxa DI (CDI) diária, em % ao dia. */
    public const SERIE_CDI_DIARIO = 12;

    /** Taxa DI (CDI) anualizada base 252, em % ao ano. */
    public const SERIE_CDI_ANUAL = 4389;

    /** Meta Selic definida pelo Copom, em % ao ano. */
    public const SERIE_SELIC_META = 432;

    /**
     * Taxas diárias do CDI (em % ao dia) entre as datas, indexadas pela data Y-m-d.
     *
     * @return array<string, float>|null null quando a API está indisponível
     */
    public function cdiDiario(CarbonInterface $inicio, CarbonInterface $fim): ?array
    {
        if ($inicio->greaterThan($fim)) {
            return [];
        }

        try {
            return Cache::remember(
                "bcb:cdi:{$inicio->format('Ymd')}:{$fim->format('Ymd')}",
                now()->addHours(6),
                fn (): array => $this->buscarSerie(self::SERIE_CDI_DIARIO, [
                    'dataInicial' => $inicio->format('d/m/Y'),
                    'dataFinal' => $fim->format('d/m/Y'),
                ]),
            );
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            return null;
        }
    }

    public function cdiAnual(): ?float
    {
        return $this->ultimoValor(self::SERIE_CDI_ANUAL);
    }

    public function selicMeta(): ?float
    {
        return $this->ultimoValor(self::SERIE_SELIC_META);
    }

    private function ultimoValor(int $serie): ?float
    {
        try {
            $valores = Cache::remember(
                "bcb:ultimo:{$serie}",
                now()->addHours(6),
                fn (): array => $this->buscarSerie($serie, [], '/dados/ultimos/1'),
            );
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            return null;
        }

        return $valores === [] ? null : end($valores);
    }

    /**
     * @param  array<string, string>  $filtros
     * @return array<string, float>
     */
    private function buscarSerie(int $serie, array $filtros, string $caminho = '/dados'): array
    {
        $registros = $this->client()
            ->get("/bcdata.sgs.{$serie}{$caminho}", ['formato' => 'json', ...$filtros])
            ->throw()
            ->json();

        $valores = [];

        foreach ($registros as $registro) {
            $data = Carbon::createFromFormat('d/m/Y', $registro['data'])->format('Y-m-d');
            $valores[$data] = (float) $registro['valor'];
        }

        return $valores;
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(config('services.banco_central.base_url'))
            ->acceptJson()
            ->timeout(10)
            ->retry(2, 500, throw: false);
    }
}
