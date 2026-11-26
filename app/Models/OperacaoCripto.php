<?php

namespace App\Models;

use Database\Factories\OperacaoCriptoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['carteira_id', 'criptomoeda_id', 'tipo', 'quantidade', 'preco_unitario', 'taxas', 'data_operacao'])]
class OperacaoCripto extends Model
{
    /** @use HasFactory<OperacaoCriptoFactory> */
    use HasFactory;

    protected $table = 'operacoes_cripto';

    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantidade' => 'decimal:8',
            'preco_unitario' => 'decimal:2',
            'taxas' => 'decimal:2',
            'data_operacao' => 'date',
        ];
    }

    /** @return BelongsTo<Carteira, $this> */
    public function carteira(): BelongsTo
    {
        return $this->belongsTo(Carteira::class);
    }

    /** @return BelongsTo<Criptomoeda, $this> */
    public function criptomoeda(): BelongsTo
    {
        return $this->belongsTo(Criptomoeda::class);
    }
}
