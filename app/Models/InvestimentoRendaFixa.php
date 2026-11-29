<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\InvestimentoRendaFixaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $tipo
 * @property string|null $indexador
 * @property string $valor_aplicado
 * @property string|null $taxa
 * @property CarbonInterface $data_aplicacao
 * @property CarbonInterface|null $data_vencimento
 */
#[Fillable(['tipo', 'indexador', 'valor_aplicado', 'taxa', 'data_aplicacao', 'data_vencimento'])]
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

    public const INDEXADOR_PREFIXADO = 'prefixado';

    public const INDEXADOR_CDI = 'cdi';

    /** @var array<string, string> */
    public const INDEXADORES = [
        self::INDEXADOR_PREFIXADO => 'Prefixado (% ao ano)',
        self::INDEXADOR_CDI => 'Pós-fixado (% do CDI)',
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

    public function rentabilidadeFormatada(): string
    {
        if ($this->taxa === null) {
            return $this->indexador === self::INDEXADOR_CDI ? '100% do CDI' : '—';
        }

        $taxa = rtrim(rtrim(number_format((float) $this->taxa, 4, ',', '.'), '0'), ',');

        return $this->indexador === self::INDEXADOR_CDI ? "{$taxa}% do CDI" : "{$taxa}% a.a.";
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
