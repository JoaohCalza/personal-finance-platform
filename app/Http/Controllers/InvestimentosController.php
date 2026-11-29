<?php

namespace App\Http\Controllers;

use App\Services\ResumoFinanceiroService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class InvestimentosController extends Controller
{
    public function __invoke(Request $request, ResumoFinanceiroService $resumo): View
    {
        return view('investimentos.index', [
            'cripto' => $resumo->carteiraCripto($request->user(), $this->moedaExibicao($request)),
            'rendaFixa' => $resumo->rendaFixa($request->user()),
            'lucroRealizado' => $resumo->lucroRealizado($request->user(), now()->startOfMonth(), now()->endOfMonth()),
        ]);
    }
}
