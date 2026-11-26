<?php

namespace App\Http\Controllers;

use App\Models\Alerta;
use App\Models\Criptomoeda;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AlertaController extends Controller
{
    public function index(Request $request): View
    {
        $alertas = $request->user()->alertas()->with('criptomoeda')->orderBy('id')->get();

        return view('alertas.index', compact('alertas'));
    }

    public function create(): View
    {
        $criptomoedas = Criptomoeda::orderBy('nome')->get();

        return view('alertas.create', compact('criptomoedas'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->alertas()->create($this->validateAlerta($request));

        return redirect()->route('alertas.index')->with('success', 'Alerta criado com sucesso.');
    }

    public function show(Request $request, Alerta $alerta): View
    {
        $this->ensureUserOwnsAlerta($request, $alerta);

        return view('alertas.show', compact('alerta'));
    }

    public function edit(Request $request, Alerta $alerta): View
    {
        $this->ensureUserOwnsAlerta($request, $alerta);

        $criptomoedas = Criptomoeda::orderBy('nome')->get();

        return view('alertas.edit', compact('alerta', 'criptomoedas'));
    }

    public function update(Request $request, Alerta $alerta): RedirectResponse
    {
        $this->ensureUserOwnsAlerta($request, $alerta);

        $alerta->update($this->validateAlerta($request));

        return redirect()->route('alertas.index')->with('success', 'Alerta atualizado com sucesso.');
    }

    public function destroy(Request $request, Alerta $alerta): RedirectResponse
    {
        $this->ensureUserOwnsAlerta($request, $alerta);

        $alerta->delete();

        return redirect()->route('alertas.index')->with('success', 'Alerta excluído com sucesso.');
    }

    private function ensureUserOwnsAlerta(Request $request, Alerta $alerta): void
    {
        abort_unless($alerta->user_id === $request->user()->id, 403);
    }

    /** @return array{criptomoeda_id: int, tipo: string, valor_alvo: string, ativo: bool} */
    private function validateAlerta(Request $request): array
    {
        $dados = $request->validate([
            'criptomoeda_id' => 'required|integer|exists:criptomoedas,id',
            'tipo' => 'required|in:acima,abaixo',
            'valor_alvo' => 'required|numeric|decimal:0,2|gt:0|max:9999999999999.99',
            'ativo' => 'nullable|boolean',
        ]);

        $dados['ativo'] = $request->boolean('ativo');

        return $dados;
    }
}
