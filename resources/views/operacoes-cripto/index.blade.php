<x-layouts::app :title="__('Operações')">
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl" level="1">{{ __('Operações') }}</flux:heading>
                <flux:subheading>{{ __('Compras e vendas de criptomoedas.') }}</flux:subheading>
            </div>

            <flux:button variant="primary" icon="plus" :href="route('operacoes-cripto.create')" wire:navigate>
                {{ __('Nova operação') }}
            </flux:button>
        </div>

        @include('partials.flash')

        @if ($operacoes->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
                <flux:text>{{ __('Nenhuma operação cadastrada.') }}</flux:text>
            </div>
        @else
            <flux:table :paginate="$operacoes">
                <flux:table.columns>
                    <flux:table.column>{{ __('Data') }}</flux:table.column>
                    <flux:table.column>{{ __('Tipo') }}</flux:table.column>
                    <flux:table.column>{{ __('Criptomoeda') }}</flux:table.column>
                    <flux:table.column>{{ __('Carteira') }}</flux:table.column>
                    <flux:table.column>{{ __('Quantidade') }}</flux:table.column>
                    <flux:table.column>{{ __('Preço unitário') }}</flux:table.column>
                    <flux:table.column>{{ __('Resultado da venda') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Ações') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($operacoes as $operacao)
                        <flux:table.row :key="$operacao->id">
                            <flux:table.cell>{{ $operacao->data_operacao->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell><flux:badge size="sm" :color="$operacao->tipo === 'compra' ? 'green' : 'red'">{{ ucfirst($operacao->tipo) }}</flux:badge></flux:table.cell>
                            <flux:table.cell variant="strong">{{ $operacao->criptomoeda->simbolo }}</flux:table.cell>
                            <flux:table.cell>{{ $operacao->carteira->nome }}</flux:table.cell>
                            <flux:table.cell>{{ rtrim(rtrim(number_format((float) $operacao->quantidade, 8, ',', '.'), '0'), ',') }}</flux:table.cell>
                            <flux:table.cell>R$ {{ number_format((float) $operacao->preco_unitario, 2, ',', '.') }}</flux:table.cell>
                            <flux:table.cell>
                                @isset($resultados[$operacao->id])
                                    <x-moeda :valor="$resultados[$operacao->id]['resultado']" sinal colorido class="font-medium" />
                                    <x-variacao :valor="$resultados[$operacao->id]['percentual']" class="block text-xs" />
                                @else
                                    <span class="text-zinc-400">—</span>
                                @endisset
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <div class="flex justify-end gap-1">
                                    <flux:button size="sm" variant="ghost" icon="eye" :href="route('operacoes-cripto.show', $operacao)" wire:navigate :aria-label="__('Ver')" />
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('operacoes-cripto.edit', $operacao)" wire:navigate :aria-label="__('Editar')" />
                                    <form method="POST" action="{{ route('operacoes-cripto.destroy', $operacao) }}" data-confirm="{{ __('Excluir esta operação?') }}">
                                        @csrf
                                        @method('DELETE')
                                        <flux:button size="sm" variant="ghost" icon="trash" type="submit" class="text-red-500!" :aria-label="__('Excluir')" />
                                    </form>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </div>
</x-layouts::app>
