<?php

namespace App\Models;

use Database\Factories\InvestimentoRendaFixaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tipo', 'valor_aplicado', 'taxa', 'data_aplicacao', 'data_vencimento'])]
class InvestimentoRendaFixa extends Model
{
    /** @use HasFactory<InvestimentoRendaFixaFactory> */
    use HasFactory;

    protected $table = 'investimentos_renda_fixa';

    public $timestamps = false;

    /** @var array<string, string> */
    public const TIPOS = [
        'cdb' => 'CDB',
        'lci' => 'LCI',
        'lca' => 'LCA',
        'tesouro_direto' => 'Tesouro Direto',
        'debenture' => 'Debênture',
        'outro' => 'Outro',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor_aplicado' => 'decimal:2',
            'taxa' => 'decimal:4',
            'data_aplicacao' => 'date',
            'data_vencimento' => 'date',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
