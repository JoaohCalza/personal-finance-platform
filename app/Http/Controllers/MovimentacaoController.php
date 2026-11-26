<?php

namespace App\Http\Controllers;

use App\Models\Movimentacao;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MovimentacaoController extends Controller
{
    public function index(Request $request): View
    {
        $movimentacoes = $request->user()->movimentacoes()
            ->with('categoria')
            ->orderByDesc('data_movimentacao')
            ->orderByDesc('id')
            ->paginate(15);

        return view('movimentacoes.index', compact('movimentacoes'));
    }

    public function create(Request $request): View
    {
        $categorias = $request->user()->categorias()->orderBy('nome')->get();

        return view('movimentacoes.create', compact('categorias'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->movimentacoes()->create($this->validateMovimentacao($request));

        return redirect()->route('movimentacoes.index')->with('success', 'Movimentação criada com sucesso.');
    }

    public function show(Request $request, Movimentacao $movimentacao): View
    {
        $this->ensureUserOwnsMovimentacao($request, $movimentacao);

        return view('movimentacoes.show', compact('movimentacao'));
    }

    public function edit(Request $request, Movimentacao $movimentacao): View
    {
        $this->ensureUserOwnsMovimentacao($request, $movimentacao);

        $categorias = $request->user()->categorias()->orderBy('nome')->get();

        return view('movimentacoes.edit', compact('movimentacao', 'categorias'));
    }

    public function update(Request $request, Movimentacao $movimentacao): RedirectResponse
    {
        $this->ensureUserOwnsMovimentacao($request, $movimentacao);

        $movimentacao->update($this->validateMovimentacao($request));

        return redirect()->route('movimentacoes.index')->with('success', 'Movimentação atualizada com sucesso.');
    }

    public function destroy(Request $request, Movimentacao $movimentacao): RedirectResponse
    {
        $this->ensureUserOwnsMovimentacao($request, $movimentacao);

        $movimentacao->delete();

        return redirect()->route('movimentacoes.index')->with('success', 'Movimentação excluída com sucesso.');
    }

    private function ensureUserOwnsMovimentacao(Request $request, Movimentacao $movimentacao): void
    {
        abort_unless($movimentacao->user_id === $request->user()->id, 403);
    }

    /** @return array{categoria_id: int, tipo: string, valor: string, descricao: string|null, data_movimentacao: string} */
    private function validateMovimentacao(Request $request): array
    {
        return $request->validate([
            'categoria_id' => ['required', 'integer', Rule::exists('categorias', 'id')->where('user_id', $request->user()->id)],
            'tipo' => 'required|in:receita,despesa',
            'valor' => 'required|numeric|decimal:0,2|gt:0|max:9999999999999.99',
            'descricao' => 'nullable|string|max:255',
            'data_movimentacao' => 'required|date',
        ]);
    }
}
