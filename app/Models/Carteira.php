<?php

namespace App\Models;

use Database\Factories\CarteiraFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome'])]
class Carteira extends Model
{
    /** @use HasFactory<CarteiraFactory> */
    use HasFactory;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<AtivoCarteira, $this> */
    public function ativosCarteira(): HasMany
    {
        return $this->hasMany(AtivoCarteira::class);
    }

    /** @return HasMany<OperacaoCripto, $this> */
    public function operacoesCripto(): HasMany
    {
        return $this->hasMany(OperacaoCripto::class);
    }
}
