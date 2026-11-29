<?php

use App\Http\Controllers\AlertaController;
use App\Http\Controllers\CarteiraController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\CriptomoedaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvestimentoRendaFixaController;
use App\Http\Controllers\InvestimentosController;
use App\Http\Controllers\MovimentacaoController;
use App\Http\Controllers\OperacaoCriptoController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('investimentos', InvestimentosController::class)->name('investimentos.index');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('categorias', CategoriaController::class);
    Route::resource('carteiras', CarteiraController::class);
    Route::resource('criptomoedas', CriptomoedaController::class);
    Route::resource('alertas', AlertaController::class);
    Route::resource('movimentacoes', MovimentacaoController::class)->parameters(['movimentacoes' => 'movimentacao']);
    Route::resource('operacoes-cripto', OperacaoCriptoController::class)->parameters(['operacoes-cripto' => 'operacaoCripto']);
    Route::resource('investimentos-renda-fixa', InvestimentoRendaFixaController::class)->parameters(['investimentos-renda-fixa' => 'investimentoRendaFixa']);
    Route::get('usuarios', [UserController::class, 'index'])->name('usuarios.index');
});

require __DIR__.'/settings.php';
