<?php

namespace Tests\Feature;

use App\Models\InvestimentoRendaFixa;
use App\Services\RendaFixaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RendaFixaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_prefixed_investment_compounds_annual_rate_by_calendar_days(): void
    {
        $investimento = InvestimentoRendaFixa::factory()->create([
            'indexador' => 'prefixado', 'valor_aplicado' => 1000, 'taxa' => 10,
            'data_aplicacao' => '2025-01-01', 'data_vencimento' => null,
        ]);

        $valor = app(RendaFixaService::class)->valorAtual($investimento, Carbon::parse('2026-01-01'));

        $this->assertSame(1100.0, $valor);
    }

    public function test_value_stops_growing_after_maturity(): void
    {
        $investimento = InvestimentoRendaFixa::factory()->create([
            'indexador' => 'prefixado', 'valor_aplicado' => 1000, 'taxa' => 10,
            'data_aplicacao' => '2025-01-01', 'data_vencimento' => '2026-01-01',
        ]);

        $this->assertSame(1100.0, app(RendaFixaService::class)->valorAtual($investimento, Carbon::parse('2027-06-01')));
    }

    public function test_cdi_investment_accumulates_daily_cdi_times_contracted_percentage(): void
    {
        $this->fakeApisExternas(cdiDiario: [
            ['data' => '02/11/2026', 'valor' => '0.050000'],
            ['data' => '03/11/2026', 'valor' => '0.050000'],
        ]);
        $investimento = InvestimentoRendaFixa::factory()->create([
            'indexador' => 'cdi', 'valor_aplicado' => 10000, 'taxa' => 110,
            'data_aplicacao' => '2026-11-02', 'data_vencimento' => null,
        ]);

        $valor = app(RendaFixaService::class)->valorAtual($investimento, Carbon::parse('2026-11-04'));

        $this->assertSame(round(10000 * (1 + 0.0005 * 1.1) ** 2, 2), $valor);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'bcdata.sgs.12/dados')
            && $request['dataInicial'] === '02/11/2026'
            && $request['dataFinal'] === '03/11/2026');
    }

    public function test_cdi_investment_value_is_unknown_when_central_bank_is_unavailable(): void
    {
        Http::fake(['api.bcb.gov.br/*' => Http::response([], 503)]);
        $investimento = InvestimentoRendaFixa::factory()->create([
            'indexador' => 'cdi', 'taxa' => 100, 'data_aplicacao' => '2026-11-02', 'data_vencimento' => null,
        ]);

        $this->assertNull(app(RendaFixaService::class)->valorAtual($investimento, Carbon::parse('2026-11-04')));
    }

    public function test_prefixed_projection_at_maturity_compounds_from_current_value(): void
    {
        $investimento = InvestimentoRendaFixa::factory()->create([
            'indexador' => 'prefixado', 'valor_aplicado' => 1000, 'taxa' => 10,
            'data_aplicacao' => '2026-01-01', 'data_vencimento' => '2028-01-01',
        ]);

        $projecao = app(RendaFixaService::class)->valorNoVencimento($investimento, Carbon::parse('2026-01-01'));

        $this->assertSame(round(1000 * 1.1 ** (730 / 365), 2), $projecao);
    }

    public function test_cdi_projection_assumes_current_annual_cdi_until_maturity(): void
    {
        $this->fakeApisExternas();
        $investimento = InvestimentoRendaFixa::factory()->create([
            'indexador' => 'cdi', 'valor_aplicado' => 10000, 'taxa' => 100,
            'data_aplicacao' => '2026-11-04', 'data_vencimento' => '2027-11-04',
        ]);

        $projecao = app(RendaFixaService::class)->valorNoVencimento($investimento, Carbon::parse('2026-11-04'));

        $this->assertEqualsWithDelta(10000 * 1.1365, $projecao, 1.0);
    }

    public function test_investment_without_maturity_has_no_projection(): void
    {
        $investimento = InvestimentoRendaFixa::factory()->create(['data_vencimento' => null]);

        $this->assertNull(app(RendaFixaService::class)->valorNoVencimento($investimento));
    }
}
