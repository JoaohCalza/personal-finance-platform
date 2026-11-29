<?php

namespace Tests\Feature;

use App\Models\AtivoCarteira;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_and_admin_accounts_are_created_with_consistent_positions_and_can_be_reseeded(): void
    {
        $outroUsuario = User::factory()->create();

        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $demo = User::where('email', 'demo@financas.local')->sole();
        $admin = User::where('email', 'admin@financas.local')->sole();
        $this->assertTrue(Hash::check('Demo@1234', $demo->password));
        $this->assertFalse((bool) $demo->is_admin);
        $this->assertTrue($admin->is_admin);
        $this->assertSame(10, $demo->movimentacoes()->count());
        $this->assertSame(2, $demo->investimentosRendaFixa()->count());

        $ethereum = AtivoCarteira::whereRelation('carteira', 'user_id', $demo->id)
            ->whereRelation('criptomoeda', 'api_id', 'ethereum')
            ->sole();
        $this->assertSame('1.00000000', $ethereum->quantidade);
        $this->assertSame('9803.33', $ethereum->preco_medio);
        $this->assertModelExists($outroUsuario);
    }
}
