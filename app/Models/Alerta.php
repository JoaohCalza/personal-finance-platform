<?php

namespace App\Models;

use Database\Factories\AlertaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['criptomoeda_id', 'tipo', 'valor_alvo', 'ativo', 'disparado_em'])]
class Alerta extends Model
{
    /** @use HasFactory<AlertaFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor_alvo' => 'decimal:2',
            'ativo' => 'boolean',
            'disparado_em' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Criptomoeda, $this> */
    public function criptomoeda(): BelongsTo
    {
        return $this->belongsTo(Criptomoeda::class);
    }
}
