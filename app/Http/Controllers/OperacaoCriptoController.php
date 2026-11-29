<?php

namespace App\Http\Controllers;

use App\Models\Carteira;
use App\Models\Criptomoeda;
use App\Models\OperacaoCripto;
use App\Services\CoinGeckoService;
use App\Services\PosicaoCriptoService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OperacaoCriptoController extends Controller
{
    public function __construct(
        private PosicaoCriptoService $posicaoCripto,
        private CoinGeckoService $coinGecko,
    ) {}

    public function index(Request $request): View
    {
        $operacoes = OperacaoCripto::whereRelation('carteira', 'user_id', $request->user()->id)
            ->with(['carteira', 'criptomoeda'])
            ->orderByDesc('data_operacao')
            ->orderByDesc('id')
            ->paginate(15);

        return view('operacoes-cripto.index', [
            'operacoes' => $operacoes,
            'resultados' => $this->posicaoCripto->resultadosRealizados($request->user()),
        ]);
    }

    public function create(Request $request): View
    {
        return view('operacoes-cripto.create', $this->formOptions($request));
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $this->validateOperacaoCripto($request);

        DB::transaction(function () use ($dados): void {
            $operacao = OperacaoCripto::create($dados);
            $this->posicaoCripto->recalcular($operacao->carteira_id, $operacao->criptomoeda_id);
        });

        return redirect()->route('operacoes-cripto.index')->with('success', 'Operação criada com sucesso.');
    }

    public function show(Request $request, OperacaoCripto $operacaoCripto): View
    {
        $this->ensureUserOwnsOperacaoCripto($request, $operacaoCripto);

        return view('operacoes-cripto.show', [
            'operacao' => $operacaoCripto,
            'resultado' => $this->posicaoCripto->resultadosRealizados($request->user())[$operacaoCripto->id] ?? null,
        ]);
    }

    public function edit(Request $request, OperacaoCripto $operacaoCripto): View
    {
        $this->ensureUserOwnsOperacaoCripto($request, $operacaoCripto);

        return view('operacoes-cripto.edit', ['operacao' => $operacaoCripto, ...$this->formOptions($request)]);
    }

    public function update(Request $request, OperacaoCripto $operacaoCripto): RedirectResponse
    {
        $this->ensureUserOwnsOperacaoCripto($request, $operacaoCripto);

        $dados = $this->validateOperacaoCripto($request, $operacaoCripto);
        $posicaoAnterior = [$operacaoCripto->carteira_id, $operacaoCripto->criptomoeda_id];

        DB::transaction(function () use ($operacaoCripto, $dados, $posicaoAnterior): void {
            $operacaoCripto->update($dados);
            $this->posicaoCripto->recalcular(...$posicaoAnterior);
            $this->posicaoCripto->recalcular($operacaoCripto->carteira_id, $operacaoCripto->criptomoeda_id);
        });

        return redirect()->route('operacoes-cripto.index')->with('success', 'Operação atualizada com sucesso.');
    }

    public function destroy(Request $request, OperacaoCripto $operacaoCripto): RedirectResponse
    {
        $this->ensureUserOwnsOperacaoCripto($request, $operacaoCripto);

        DB::transaction(function () use ($operacaoCripto): void {
            $operacaoCripto->delete();
            $this->posicaoCripto->recalcular($operacaoCripto->carteira_id, $operacaoCripto->criptomoeda_id);
        });

        return redirect()->route('operacoes-cripto.index')->with('success', 'Operação excluída com sucesso.');
    }

    private function ensureUserOwnsOperacaoCripto(Request $request, OperacaoCripto $operacaoCripto): void
    {
        abort_unless($operacaoCripto->carteira->user_id === $request->user()->id, 403);
    }

    /** @return array{carteiras: Collection<int, Carteira>, criptomoedas: Collection<int, Criptomoeda>, cotacoesAtuais: array<int, float>} */
    private function formOptions(Request $request): array
    {
        $criptomoedas = Criptomoeda::orderBy('nome')->get();
        $cotacoes = $this->coinGecko->cotacoes($criptomoedas->pluck('api_id')->all());

        return [
            'carteiras' => $request->user()->carteiras()->orderBy('nome')->get(),
            'criptomoedas' => $criptomoedas,
            'cotacoesAtuais' => $criptomoedas
                ->filter(fn (Criptomoeda $criptomoeda): bool => isset($cotacoes[$criptomoeda->api_id]))
                ->mapWithKeys(fn (Criptomoeda $criptomoeda): array => [$criptomoeda->id => round($cotacoes[$criptomoeda->api_id]['preco'], 2)])
                ->all(),
        ];
    }

    /** @return array{carteira_id: int, criptomoeda_id: int, tipo: string, quantidade: string, preco_unitario: string, taxas: string|null, data_operacao: string} */
    private function validateOperacaoCripto(Request $request, ?OperacaoCripto $operacaoAtual = null): array
    {
        $dados = $request->validate([
            'carteira_id' => ['required', 'integer', Rule::exists('carteiras', 'id')->where('user_id', $request->user()->id)],
            'criptomoeda_id' => 'required|integer|exists:criptomoedas,id',
            'tipo' => 'required|in:compra,venda',
            'quantidade' => 'required|numeric|decimal:0,8|gt:0|max:999999999999.99999999',
            'preco_unitario' => 'required|numeric|decimal:0,2|min:0|max:9999999999999.99',
            'taxas' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999999.99',
            'data_operacao' => 'required|date',
        ]);

        if ($dados['tipo'] === 'venda') {
            $disponivel = $this->posicaoCripto->quantidadeDisponivel((int) $dados['carteira_id'], (int) $dados['criptomoeda_id'], $operacaoAtual?->id);

            if ((float) $dados['quantidade'] > $disponivel) {
                throw ValidationException::withMessages([
                    'quantidade' => 'Quantidade maior que a disponível nesta carteira ('.rtrim(rtrim(number_format($disponivel, 8, ',', '.'), '0'), ',').').',
                ]);
            }
        }

        return $dados;
    }
}
