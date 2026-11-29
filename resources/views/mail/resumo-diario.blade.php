@php($brl = fn (?float $valor): string => $valor === null ? 'indisponível' : ($valor < 0 ? '−' : '').'R$ '.number_format(abs($valor), 2, ',', '.'))
@php($pct = fn (?float $valor): string => $valor === null ? '—' : ($valor > 0 ? '+' : '').number_format($valor, 2, ',', '.').'%')
<x-mail::message>
# Olá, {{ $nome }}!

Aqui está o seu resumo financeiro.

## Movimentações de {{ $data->format('d/m/Y') }}

| | |
|:--|--:|
| Receitas | {{ $brl($resumo['ontem']['receitas']) }} |
| Despesas | {{ $brl($resumo['ontem']['despesas']) }} |
| **Saldo do dia** | **{{ $brl($resumo['ontem']['saldo']) }}** |

## Mês até agora

| | |
|:--|--:|
| Receitas | {{ $brl($resumo['mes']['receitas']) }} |
| Despesas | {{ $brl($resumo['mes']['despesas']) }} |
| Saldo do mês | {{ $brl($resumo['mes']['saldo']) }} |
| **Saldo disponível total** | **{{ $brl($resumo['saldo_disponivel']) }}** |

## Investimentos

| | Aplicado | Valor atual |
|:--|--:|--:|
| Criptomoedas | {{ $brl($resumo['cripto']['valor_investido']) }} | {{ $brl($resumo['cripto']['valor_atual']) }} |
| Renda fixa | {{ $brl($resumo['renda_fixa']['valor_aplicado']) }} | {{ $brl($resumo['renda_fixa']['valor_atual']) }} |

@if ($resumo['cripto']['posicoes'] !== [])
### Desempenho das criptomoedas

| Ativo | Cotação | 24h | Resultado |
|:--|--:|--:|--:|
@foreach ($resumo['cripto']['posicoes'] as $posicao)
| {{ $posicao['ativo']->criptomoeda->simbolo }} ({{ $posicao['ativo']->carteira->nome }}) | {{ $brl($posicao['preco_atual']) }} | {{ $pct($posicao['variacao_24h']) }} | {{ $brl($posicao['resultado']) }} ({{ $pct($posicao['resultado_percentual']) }}) |
@endforeach

**Resultado em aberto:** {{ $brl($resumo['cripto']['resultado']) }} ({{ $pct($resumo['cripto']['resultado_percentual']) }})
@endif

**Lucro realizado em vendas:** {{ $brl($resumo['lucro_realizado']['periodo']) }} no mês · {{ $brl($resumo['lucro_realizado']['total']) }} no total

<x-mail::button :url="route('dashboard')">
Abrir o painel
</x-mail::button>

Você pode desativar este e-mail em Configurações › Perfil.
</x-mail::message>
