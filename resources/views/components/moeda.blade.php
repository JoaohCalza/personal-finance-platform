@props(['valor', 'sinal' => false, 'colorido' => false, 'moeda' => 'brl'])

@if ($valor === null)
    <span {{ $attributes->class('text-zinc-400') }}>{{ __('Indisponível') }}</span>
@else
    <span {{ $attributes->class([
        'text-green-600 dark:text-green-400' => $colorido && $valor > 0,
        'text-red-600 dark:text-red-400' => $colorido && $valor < 0,
    ]) }}>{{ $sinal && $valor > 0 ? '+' : '' }}{{ $valor < 0 ? '−' : '' }}{{ $moeda === 'usd' ? 'US$' : 'R$' }} {{ number_format(abs($valor), 2, ',', '.') }}</span>
@endif
