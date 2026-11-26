<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Movimentacao;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Movimentacao> */
class MovimentacaoFactory extends Factory
{
    /** @return array{user_id: UserFactory, categoria_id: \Closure(array<string, mixed>): CategoriaFactory, tipo: string, valor: float, descricao: string, data_movimentacao: string} */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'categoria_id' => fn (array $attributes): CategoriaFactory => Categoria::factory()->state(['user_id' => $attributes['user_id']]),
            'tipo' => 'despesa',
            'valor' => fake()->randomFloat(2, 1, 5000),
            'descricao' => fake()->sentence(3),
            'data_movimentacao' => fake()->date(),
        ];
    }
}
