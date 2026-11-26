<?php

namespace Database\Seeders;

use App\Models\Criptomoeda;
use Illuminate\Database\Seeder;

class CriptomoedaSeeder extends Seeder
{
    /**
     * Seed the most common cryptocurrencies, identified by their CoinGecko API id.
     */
    public function run(): void
    {
        $criptomoedas = [
            ['nome' => 'Bitcoin', 'simbolo' => 'BTC', 'api_id' => 'bitcoin'],
            ['nome' => 'Ethereum', 'simbolo' => 'ETH', 'api_id' => 'ethereum'],
            ['nome' => 'Tether', 'simbolo' => 'USDT', 'api_id' => 'tether'],
            ['nome' => 'BNB', 'simbolo' => 'BNB', 'api_id' => 'binancecoin'],
            ['nome' => 'Solana', 'simbolo' => 'SOL', 'api_id' => 'solana'],
            ['nome' => 'XRP', 'simbolo' => 'XRP', 'api_id' => 'ripple'],
            ['nome' => 'Cardano', 'simbolo' => 'ADA', 'api_id' => 'cardano'],
            ['nome' => 'Dogecoin', 'simbolo' => 'DOGE', 'api_id' => 'dogecoin'],
        ];

        foreach ($criptomoedas as $criptomoeda) {
            Criptomoeda::updateOrCreate(['api_id' => $criptomoeda['api_id']], $criptomoeda);
        }
    }
}
