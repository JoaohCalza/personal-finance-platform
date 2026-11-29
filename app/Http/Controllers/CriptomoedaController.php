<?php

namespace App\Http\Controllers;

use App\Models\Criptomoeda;
use App\Services\AnalisePrecoService;
use App\Services\CoinGeckoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CriptomoedaController extends Controller
{
    public function index(): View
    {
        $criptomoedas = Criptomoeda::orderBy('nome')->get();

        return view('criptomoedas.index', compact('criptomoedas'));
    }

    public function create(Request $request): View
    {
        $this->ensureUserIsAdmin($request);

        return view('criptomoedas.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureUserIsAdmin($request);

        Criptomoeda::create($this->validateCriptomoeda($request));

        return redirect()->route('criptomoedas.index')->with('success', 'Criptomoeda criada com sucesso.');
    }

    public function show(Criptomoeda $criptomoeda, CoinGeckoService $coinGecko, AnalisePrecoService $analisePreco): View
    {
        return view('criptomoedas.show', [
            'criptomoeda' => $criptomoeda,
            'cotacao' => $coinGecko->cotacoes([$criptomoeda->api_id])[$criptomoeda->api_id] ?? null,
            'analise' => $analisePreco->analisar($coinGecko->historico($criptomoeda->api_id)),
        ]);
    }

    public function edit(Request $request, Criptomoeda $criptomoeda): View
    {
        $this->ensureUserIsAdmin($request);

        return view('criptomoedas.edit', compact('criptomoeda'));
    }

    public function update(Request $request, Criptomoeda $criptomoeda): RedirectResponse
    {
        $this->ensureUserIsAdmin($request);

        $criptomoeda->update($this->validateCriptomoeda($request, $criptomoeda));

        return redirect()->route('criptomoedas.index')->with('success', 'Criptomoeda atualizada com sucesso.');
    }

    public function destroy(Request $request, Criptomoeda $criptomoeda): RedirectResponse
    {
        $this->ensureUserIsAdmin($request);

        $criptomoeda->delete();

        return redirect()->route('criptomoedas.index')->with('success', 'Criptomoeda excluída com sucesso.');
    }

    private function ensureUserIsAdmin(Request $request): void
    {
        abort_unless($request->user()->is_admin, 403);
    }

    /** @return array{nome: string, simbolo: string, api_id: string} */
    private function validateCriptomoeda(Request $request, ?Criptomoeda $criptomoeda = null): array
    {
        return $request->validate([
            'nome' => 'required|string|max:255',
            'simbolo' => 'required|string|max:20',
            'api_id' => ['required', 'string', 'max:255', Rule::unique('criptomoedas', 'api_id')->ignore($criptomoeda)],
        ]);
    }
}
