<?php

namespace App\Http\Controllers;

use App\Models\InvestimentoRendaFixa;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvestimentoRendaFixaController extends Controller
{
    public function index(Request $request): View
    {
        $investimentos = $request->user()->investimentosRendaFixa()
            ->orderByDesc('data_aplicacao')
            ->orderByDesc('id')
            ->get();

        return view('investimentos-renda-fixa.index', compact('investimentos'));
    }

    public function create(): View
    {
        return view('investimentos-renda-fixa.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->investimentosRendaFixa()->create($this->validateInvestimento($request));

        return redirect()->route('investimentos-renda-fixa.index')->with('success', 'Investimento criado com sucesso.');
    }

    public function show(Request $request, InvestimentoRendaFixa $investimentoRendaFixa): View
    {
        $this->ensureUserOwnsInvestimento($request, $investimentoRendaFixa);

        return view('investimentos-renda-fixa.show', ['investimento' => $investimentoRendaFixa]);
    }

    public function edit(Request $request, InvestimentoRendaFixa $investimentoRendaFixa): View
    {
        $this->ensureUserOwnsInvestimento($request, $investimentoRendaFixa);

        return view('investimentos-renda-fixa.edit', ['investimento' => $investimentoRendaFixa]);
    }

    public function update(Request $request, InvestimentoRendaFixa $investimentoRendaFixa): RedirectResponse
    {
        $this->ensureUserOwnsInvestimento($request, $investimentoRendaFixa);

        $investimentoRendaFixa->update($this->validateInvestimento($request));

        return redirect()->route('investimentos-renda-fixa.index')->with('success', 'Investimento atualizado com sucesso.');
    }

    public function destroy(Request $request, InvestimentoRendaFixa $investimentoRendaFixa): RedirectResponse
    {
        $this->ensureUserOwnsInvestimento($request, $investimentoRendaFixa);

        $investimentoRendaFixa->delete();

        return redirect()->route('investimentos-renda-fixa.index')->with('success', 'Investimento excluído com sucesso.');
    }

    private function ensureUserOwnsInvestimento(Request $request, InvestimentoRendaFixa $investimento): void
    {
        abort_unless($investimento->user_id === $request->user()->id, 403);
    }

    /** @return array{tipo: string, valor_aplicado: string, taxa: string|null, data_aplicacao: string, data_vencimento: string|null} */
    private function validateInvestimento(Request $request): array
    {
        return $request->validate([
            'tipo' => ['required', Rule::in(array_keys(InvestimentoRendaFixa::TIPOS))],
            'valor_aplicado' => 'required|numeric|decimal:0,2|gt:0|max:9999999999999.99',
            'taxa' => 'nullable|numeric|decimal:0,4|min:0|max:999999.9999',
            'data_aplicacao' => 'required|date',
            'data_vencimento' => 'nullable|date|after_or_equal:data_aplicacao',
        ]);
    }
}
