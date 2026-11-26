<?php

namespace Database\Factories;

use App\Models\Carteira;
use App\Models\Criptomoeda;
use App\Models\OperacaoCripto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OperacaoCripto> */
class OperacaoCriptoFactory extends Factory
{
    /** @return array{carteira_id: CarteiraFactory, criptomoeda_id: CriptomoedaFactory, tipo: string, quantidade: float, preco_unitario: float, taxas: float, data_operacao: string} */
    public function definition(): array
    {
        return [
            'carteira_id' => Carteira::factory(),
            'criptomoeda_id' => Criptomoeda::factory(),
            'tipo' => 'compra',
            'quantidade' => fake()->randomFloat(8, 0.0001, 100),
            'preco_unitario' => fake()->randomFloat(2, 1, 500000),
            'taxas' => fake()->randomFloat(2, 0, 50),
            'data_operacao' => fake()->date(),
        ];
    }
}
