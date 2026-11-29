<?php

namespace Database\Seeders;

use App\Models\Criptomoeda;
use App\Models\OperacaoCripto;
use App\Models\User;
use App\Services\PosicaoCriptoService;
use Illuminate\Database\Seeder;

/**
 * Cria um usuário de demonstração com dados fictícios e um administrador,
 * para testar o sistema sem cadastrar tudo à mão.
 *
 * Acesso: demo@financas.local / Demo@1234 e admin@financas.local / Admin@1234.
 * Pode ser executado novamente: os dados do usuário de demonstração são recriados.
 */
class DemoSeeder extends Seeder
{
    public function run(PosicaoCriptoService $posicaoCripto): void
    {
        $this->call(CriptomoedaSeeder::class);

        User::firstOrNew(['email' => 'admin@financas.local'])->forceFill([
            'name' => 'Administrador',
            'password' => 'Admin@1234',
            'is_admin' => true,
            'email_verified_at' => now(),
        ])->save();

        User::where('email', 'demo@financas.local')->delete();

        $user = User::forceCreate([
            'name' => 'Usuário Demo',
            'email' => 'demo@financas.local',
            'password' => 'Demo@1234',
            'email_verified_at' => now(),
            'receber_resumo_diario' => true,
        ]);

        $this->movimentacoes($user);
        $this->criptomoedas($user, $posicaoCripto);
        $this->rendaFixa($user);
        $this->alertas($user);
    }

    private function movimentacoes(User $user): void
    {
        $categorias = collect([
            'Salário' => 'receita', 'Freelance' => 'receita',
            'Moradia' => 'despesa', 'Alimentação' => 'despesa', 'Transporte' => 'despesa', 'Lazer' => 'despesa',
        ])->map(fn (string $tipo, string $nome) => $user->categorias()->create(['nome' => $nome, 'tipo' => $tipo]));

        $mesAtual = today()->startOfMonth();
        $mesAnterior = $mesAtual->copy()->subMonth();

        $lancamentos = [
            [$mesAnterior->copy()->addDays(4), 'Salário', 6800.00, 'Salário'],
            [$mesAnterior->copy()->addDays(9), 'Moradia', 1850.00, 'Aluguel'],
            [$mesAnterior->copy()->addDays(14), 'Alimentação', 742.35, 'Supermercado'],
            [$mesAtual->copy()->addDays(4), 'Salário', 6800.00, 'Salário'],
            [$mesAtual->copy()->addDays(6), 'Freelance', 1200.00, 'Site para cliente'],
            [$mesAtual->copy()->addDays(9), 'Moradia', 1850.00, 'Aluguel'],
            [$mesAtual->copy()->addDays(11), 'Alimentação', 612.48, 'Supermercado'],
            [$mesAtual->copy()->addDays(13), 'Transporte', 189.90, 'Combustível'],
            [$mesAtual->copy()->addDays(16), 'Lazer', 156.00, 'Cinema e jantar'],
            [$mesAtual->copy()->addDays(19), 'Alimentação', 87.20, 'Padaria'],
        ];

        foreach ($lancamentos as [$data, $categoria, $valor, $descricao]) {
            if ($data->isFuture()) {
                $data = today();
            }

            $user->movimentacoes()->create([
                'categoria_id' => $categorias[$categoria]->id,
                'tipo' => $categorias[$categoria]->tipo,
                'valor' => $valor,
                'descricao' => $descricao,
                'data_movimentacao' => $data,
            ]);
        }
    }

    private function criptomoedas(User $user, PosicaoCriptoService $posicaoCripto): void
    {
        $binance = $user->carteiras()->create(['nome' => 'Binance']);
        $ledger = $user->carteiras()->create(['nome' => 'Ledger']);
        $moedas = Criptomoeda::pluck('id', 'api_id');

        $operacoes = [
            [$ledger, 'bitcoin', 'compra', 0.05, 280000.00, 12.50, 120],
            [$ledger, 'bitcoin', 'compra', 0.03, 310000.00, 8.00, 60],
            [$binance, 'ethereum', 'compra', 1.5, 9800.00, 5.00, 90],
            [$binance, 'ethereum', 'venda', 0.5, 11200.00, 3.00, 30],
            [$binance, 'solana', 'compra', 12, 780.00, 4.00, 45],
        ];

        foreach ($operacoes as [$carteira, $apiId, $tipo, $quantidade, $preco, $taxas, $diasAtras]) {
            OperacaoCripto::create([
                'carteira_id' => $carteira->id,
                'criptomoeda_id' => $moedas[$apiId],
                'tipo' => $tipo,
                'quantidade' => $quantidade,
                'preco_unitario' => $preco,
                'taxas' => $taxas,
                'data_operacao' => today()->subDays($diasAtras),
            ]);

            $posicaoCripto->recalcular($carteira->id, $moedas[$apiId]);
        }
    }

    private function rendaFixa(User $user): void
    {
        $user->investimentosRendaFixa()->create([
            'tipo' => 'cdb', 'indexador' => 'cdi', 'valor_aplicado' => 10000, 'taxa' => 110,
            'data_aplicacao' => today()->subMonths(6), 'data_vencimento' => today()->addYears(2),
        ]);
        $user->investimentosRendaFixa()->create([
            'tipo' => 'tesouro_direto', 'indexador' => 'prefixado', 'valor_aplicado' => 5000, 'taxa' => 13.2,
            'data_aplicacao' => today()->subYear(), 'data_vencimento' => today()->addYears(3),
        ]);
    }

    private function alertas(User $user): void
    {
        $moedas = Criptomoeda::pluck('id', 'api_id');

        $user->alertas()->create(['criptomoeda_id' => $moedas['bitcoin'], 'tipo' => 'acima', 'valor_alvo' => 100000, 'ativo' => true]);
        $user->alertas()->create(['criptomoeda_id' => $moedas['ethereum'], 'tipo' => 'abaixo', 'valor_alvo' => 7500, 'ativo' => true]);
    }
}
