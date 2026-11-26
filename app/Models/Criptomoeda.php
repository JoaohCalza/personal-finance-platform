<?php

namespace App\Models;

use Database\Factories\CriptomoedaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome', 'simbolo', 'api_id'])]
class Criptomoeda extends Model
{
    /** @use HasFactory<CriptomoedaFactory> */
    use HasFactory;

    public $timestamps = false;

    /** @return HasMany<Alerta, $this> */
    public function alertas(): HasMany
    {
        return $this->hasMany(Alerta::class);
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
