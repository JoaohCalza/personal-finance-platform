<?php

namespace App\Http\Controllers;

use App\Services\BancoCentralService;
use App\Services\ResumoFinanceiroService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ResumoFinanceiroService $resumo, BancoCentralService $bancoCentral): View
    {
        $user = $request->user();
        $moeda = $this->moedaExibicao($request);
        $criptoEmReais = $resumo->carteiraCripto($user);

        return view('dashboard', [
            'mes' => $resumo->movimentacoes($user, now()->startOfMonth(), now()->endOfMonth()),
            'saldoDisponivel' => $resumo->saldoDisponivel($user),
            'criptoEmReais' => $criptoEmReais,
            'cripto' => $moeda === 'brl' ? $criptoEmReais : $resumo->carteiraCripto($user, $moeda),
            'lucroRealizado' => $resumo->lucroRealizado($user, now()->startOfMonth(), now()->endOfMonth()),
            'rendaFixa' => $resumo->rendaFixa($user),
            'ultimasMovimentacoes' => $user->movimentacoes()->with('categoria')->orderByDesc('data_movimentacao')->orderByDesc('id')->limit(5)->get(),
            'notificacoes' => $user->notifications()->latest()->limit(5)->get(),
            'cdiAnual' => $bancoCentral->cdiAnual(),
            'selicMeta' => $bancoCentral->selicMeta(),
        ]);
    }
}
