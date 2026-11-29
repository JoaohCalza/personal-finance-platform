@props(['valor'])

@if ($valor === null)
    <span {{ $attributes->class('text-zinc-400') }}>—</span>
@else
    <span {{ $attributes->class([
        'font-medium',
        'text-green-600 dark:text-green-400' => $valor > 0,
        'text-red-600 dark:text-red-400' => $valor < 0,
    ]) }}>{{ $valor > 0 ? '+' : '' }}{{ number_format($valor, 2, ',', '.') }}%</span>
@endif
