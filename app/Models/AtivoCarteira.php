<?php

namespace App\Models;

use Database\Factories\AtivoCarteiraFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['carteira_id', 'criptomoeda_id', 'quantidade', 'preco_medio'])]
class AtivoCarteira extends Model
{
    /** @use HasFactory<AtivoCarteiraFactory> */
    use HasFactory;

    protected $table = 'ativos_carteira';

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
            'preco_medio' => 'decimal:2',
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
