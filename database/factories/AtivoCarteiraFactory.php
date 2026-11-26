<?php

namespace Database\Factories;

use App\Models\AtivoCarteira;
use App\Models\Carteira;
use App\Models\Criptomoeda;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AtivoCarteira> */
class AtivoCarteiraFactory extends Factory
{
    /** @return array{carteira_id: CarteiraFactory, criptomoeda_id: CriptomoedaFactory, quantidade: float, preco_medio: float} */
    public function definition(): array
    {
        return [
            'carteira_id' => Carteira::factory(),
            'criptomoeda_id' => Criptomoeda::factory(),
            'quantidade' => fake()->randomFloat(8, 0.0001, 100),
            'preco_medio' => fake()->randomFloat(2, 1, 500000),
        ];
    }
}
