<?php

namespace App\Http\Controllers;

use App\Models\Carteira;
use App\Models\Criptomoeda;
use App\Models\OperacaoCripto;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OperacaoCriptoController extends Controller
{
    public function index(Request $request): View
    {
        $operacoes = OperacaoCripto::whereRelation('carteira', 'user_id', $request->user()->id)
            ->with(['carteira', 'criptomoeda'])
            ->orderByDesc('data_operacao')
            ->orderByDesc('id')
            ->paginate(15);

        return view('operacoes-cripto.index', compact('operacoes'));
    }

    public function create(Request $request): View
    {
        return view('operacoes-cripto.create', $this->formOptions($request));
    }

    public function store(Request $request): RedirectResponse
    {
        OperacaoCripto::create($this->validateOperacaoCripto($request));

        return redirect()->route('operacoes-cripto.index')->with('success', 'Operação criada com sucesso.');
    }

    public function show(Request $request, OperacaoCripto $operacaoCripto): View
    {
        $this->ensureUserOwnsOperacaoCripto($request, $operacaoCripto);

        return view('operacoes-cripto.show', ['operacao' => $operacaoCripto]);
    }

    public function edit(Request $request, OperacaoCripto $operacaoCripto): View
    {
        $this->ensureUserOwnsOperacaoCripto($request, $operacaoCripto);

        return view('operacoes-cripto.edit', ['operacao' => $operacaoCripto, ...$this->formOptions($request)]);
    }

    public function update(Request $request, OperacaoCripto $operacaoCripto): RedirectResponse
    {
        $this->ensureUserOwnsOperacaoCripto($request, $operacaoCripto);

        $operacaoCripto->update($this->validateOperacaoCripto($request));

        return redirect()->route('operacoes-cripto.index')->with('success', 'Operação atualizada com sucesso.');
    }

    public function destroy(Request $request, OperacaoCripto $operacaoCripto): RedirectResponse
    {
        $this->ensureUserOwnsOperacaoCripto($request, $operacaoCripto);

        $operacaoCripto->delete();

        return redirect()->route('operacoes-cripto.index')->with('success', 'Operação excluída com sucesso.');
    }

    private function ensureUserOwnsOperacaoCripto(Request $request, OperacaoCripto $operacaoCripto): void
    {
        abort_unless($operacaoCripto->carteira->user_id === $request->user()->id, 403);
    }

    /** @return array{carteiras: Collection<int, Carteira>, criptomoedas: Collection<int, Criptomoeda>} */
    private function formOptions(Request $request): array
    {
        return [
            'carteiras' => $request->user()->carteiras()->orderBy('nome')->get(),
            'criptomoedas' => Criptomoeda::orderBy('nome')->get(),
        ];
    }

    /** @return array{carteira_id: int, criptomoeda_id: int, tipo: string, quantidade: string, preco_unitario: string, taxas: string|null, data_operacao: string} */
    private function validateOperacaoCripto(Request $request): array
    {
        return $request->validate([
            'carteira_id' => ['required', 'integer', Rule::exists('carteiras', 'id')->where('user_id', $request->user()->id)],
            'criptomoeda_id' => 'required|integer|exists:criptomoedas,id',
            'tipo' => 'required|in:compra,venda',
            'quantidade' => 'required|numeric|decimal:0,8|gt:0|max:999999999999.99999999',
            'preco_unitario' => 'required|numeric|decimal:0,2|min:0|max:9999999999999.99',
            'taxas' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999999.99',
            'data_operacao' => 'required|date',
        ]);
    }
}
