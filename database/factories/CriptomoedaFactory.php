<?php

namespace Database\Factories;

use App\Models\Criptomoeda;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Criptomoeda> */
class CriptomoedaFactory extends Factory
{
    /** @return array{nome: string, simbolo: string, api_id: string} */
    public function definition(): array
    {
        $nome = ucfirst(fake()->unique()->word()).'coin';

        return [
            'nome' => $nome,
            'simbolo' => strtoupper(fake()->unique()->lexify('???')),
            'api_id' => strtolower($nome),
        ];
    }
}
