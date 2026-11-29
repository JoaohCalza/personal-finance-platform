<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Moeda de exibição das criptomoedas ('brl' ou 'usd'), escolhida pelo parâmetro ?moeda= e lembrada na sessão.
     *
     * @return 'brl'|'usd'
     */
    protected function moedaExibicao(Request $request): string
    {
        if (in_array($request->query('moeda'), ['brl', 'usd'], true)) {
            $request->session()->put('moeda_exibicao', $request->query('moeda'));
        }

        return $request->session()->get('moeda_exibicao') === 'usd' ? 'usd' : 'brl';
    }
}
