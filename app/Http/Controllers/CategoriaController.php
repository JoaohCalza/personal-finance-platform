<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    public function index(Request $request): View
    {
        $categorias = $request->user()->categorias()->orderBy('nome')->get();

        return view('categorias.index', compact('categorias'));
    }

    public function create(): View
    {
        return view('categorias.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->categorias()->create($this->validateCategoria($request));

        return redirect()->route('categorias.index')->with('success', 'Categoria criada com sucesso.');
    }

    public function show(Request $request, Categoria $categoria): View
    {
        $this->ensureUserOwnsCategoria($request, $categoria);

        return view('categorias.show', compact('categoria'));
    }

    public function edit(Request $request, Categoria $categoria): View
    {
        $this->ensureUserOwnsCategoria($request, $categoria);

        return view('categorias.edit', compact('categoria'));
    }

    public function update(Request $request, Categoria $categoria): RedirectResponse
    {
        $this->ensureUserOwnsCategoria($request, $categoria);

        $categoria->update($this->validateCategoria($request));

        return redirect()->route('categorias.index')->with('success', 'Categoria atualizada com sucesso.');
    }

    public function destroy(Request $request, Categoria $categoria): RedirectResponse
    {
        $this->ensureUserOwnsCategoria($request, $categoria);

        $categoria->delete();

        return redirect()->route('categorias.index')->with('success', 'Categoria excluída com sucesso.');
    }

    private function ensureUserOwnsCategoria(Request $request, Categoria $categoria): void
    {
        abort_unless($categoria->user_id === $request->user()->id, 403);
    }

    /** @return array{nome: string, tipo: string} */
    private function validateCategoria(Request $request): array
    {
        return $request->validate([
            'nome' => 'required|string|max:255',
            'tipo' => 'required|in:receita,despesa',
        ]);
    }
}
