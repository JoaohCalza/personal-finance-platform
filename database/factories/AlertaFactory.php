<?php

namespace Database\Factories;

use App\Models\Alerta;
use App\Models\Criptomoeda;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Alerta> */
class AlertaFactory extends Factory
{
    /** @return array{user_id: UserFactory, criptomoeda_id: CriptomoedaFactory, tipo: string, valor_alvo: float, ativo: bool} */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'criptomoeda_id' => Criptomoeda::factory(),
            'tipo' => 'acima',
            'valor_alvo' => fake()->randomFloat(2, 1, 500000),
            'ativo' => true,
        ];
    }

    public function inativo(): static
    {
        return $this->state(fn (array $attributes): array => ['ativo' => false]);
    }
}
