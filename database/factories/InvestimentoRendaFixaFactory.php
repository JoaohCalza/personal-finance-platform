<?php

namespace Database\Factories;

use App\Models\InvestimentoRendaFixa;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InvestimentoRendaFixa> */
class InvestimentoRendaFixaFactory extends Factory
{
    /** @return array{user_id: UserFactory, tipo: string, valor_aplicado: float, taxa: float, data_aplicacao: string, data_vencimento: string} */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'tipo' => 'cdb',
            'indexador' => 'prefixado',
            'valor_aplicado' => fake()->randomFloat(2, 100, 100000),
            'taxa' => fake()->randomFloat(4, 5, 15),
            'data_aplicacao' => '2026-01-10',
            'data_vencimento' => '2028-01-10',
        ];
    }
}
