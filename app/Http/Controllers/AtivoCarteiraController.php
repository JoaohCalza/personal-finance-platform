<?php

namespace App\Http\Controllers;

use App\Models\AtivoCarteira;
use App\Models\Carteira;
use App\Models\Criptomoeda;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AtivoCarteiraController extends Controller
{
    public function index(Request $request): View
    {
        $ativos = AtivoCarteira::whereRelation('carteira', 'user_id', $request->user()->id)
            ->with(['carteira', 'criptomoeda'])
            ->orderBy('carteira_id')
            ->orderBy('id')
            ->get();

        return view('ativos-carteira.index', compact('ativos'));
    }

    public function create(Request $request): View
    {
        return view('ativos-carteira.create', $this->formOptions($request));
    }

    public function store(Request $request): RedirectResponse
    {
        AtivoCarteira::create($this->validateAtivoCarteira($request));

        return redirect()->route('ativos-carteira.index')->with('success', 'Ativo criado com sucesso.');
    }

    public function show(Request $request, AtivoCarteira $ativoCarteira): View
    {
        $this->ensureUserOwnsAtivoCarteira($request, $ativoCarteira);

        return view('ativos-carteira.show', ['ativo' => $ativoCarteira]);
    }

    public function edit(Request $request, AtivoCarteira $ativoCarteira): View
    {
        $this->ensureUserOwnsAtivoCarteira($request, $ativoCarteira);

        return view('ativos-carteira.edit', ['ativo' => $ativoCarteira, ...$this->formOptions($request)]);
    }

    public function update(Request $request, AtivoCarteira $ativoCarteira): RedirectResponse
    {
        $this->ensureUserOwnsAtivoCarteira($request, $ativoCarteira);

        $ativoCarteira->update($this->validateAtivoCarteira($request));

        return redirect()->route('ativos-carteira.index')->with('success', 'Ativo atualizado com sucesso.');
    }

    public function destroy(Request $request, AtivoCarteira $ativoCarteira): RedirectResponse
    {
        $this->ensureUserOwnsAtivoCarteira($request, $ativoCarteira);

        $ativoCarteira->delete();

        return redirect()->route('ativos-carteira.index')->with('success', 'Ativo excluído com sucesso.');
    }

    private function ensureUserOwnsAtivoCarteira(Request $request, AtivoCarteira $ativoCarteira): void
    {
        abort_unless($ativoCarteira->carteira->user_id === $request->user()->id, 403);
    }

    /** @return array{carteiras: Collection<int, Carteira>, criptomoedas: Collection<int, Criptomoeda>} */
    private function formOptions(Request $request): array
    {
        return [
            'carteiras' => $request->user()->carteiras()->orderBy('nome')->get(),
            'criptomoedas' => Criptomoeda::orderBy('nome')->get(),
        ];
    }

    /** @return array{carteira_id: int, criptomoeda_id: int, quantidade: string, preco_medio: string} */
    private function validateAtivoCarteira(Request $request): array
    {
        return $request->validate([
            'carteira_id' => ['required', 'integer', Rule::exists('carteiras', 'id')->where('user_id', $request->user()->id)],
            'criptomoeda_id' => 'required|integer|exists:criptomoedas,id',
            'quantidade' => 'required|numeric|decimal:0,8|gt:0|max:999999999999.99999999',
            'preco_medio' => 'required|numeric|decimal:0,2|min:0|max:9999999999999.99',
        ]);
    }
}
