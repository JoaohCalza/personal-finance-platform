<x-layouts::app :title="__('Ativos')">
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl" level="1">{{ __('Ativos') }}</flux:heading>
                <flux:subheading>{{ __('Posições de criptomoedas em cada carteira.') }}</flux:subheading>
            </div>

            <flux:button variant="primary" icon="plus" :href="route('ativos-carteira.create')" wire:navigate>
                {{ __('Novo ativo') }}
            </flux:button>
        </div>

        @include('partials.flash')

        @if ($ativos->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
                <flux:text>{{ __('Nenhum ativo cadastrado.') }}</flux:text>
            </div>
        @else
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Carteira') }}</flux:table.column>
                    <flux:table.column>{{ __('Criptomoeda') }}</flux:table.column>
                    <flux:table.column>{{ __('Quantidade') }}</flux:table.column>
                    <flux:table.column>{{ __('Preço médio') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Ações') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($ativos as $ativo)
                        <flux:table.row :key="$ativo->id">
                            <flux:table.cell>{{ $ativo->carteira->nome }}</flux:table.cell>
                            <flux:table.cell variant="strong">{{ $ativo->criptomoeda->nome }} ({{ $ativo->criptomoeda->simbolo }})</flux:table.cell>
                            <flux:table.cell>{{ rtrim(rtrim(number_format((float) $ativo->quantidade, 8, ',', '.'), '0'), ',') }}</flux:table.cell>
                            <flux:table.cell>R$ {{ number_format((float) $ativo->preco_medio, 2, ',', '.') }}</flux:table.cell>
                            <flux:table.cell align="end">
                                <div class="flex justify-end gap-1">
                                    <flux:button size="sm" variant="ghost" icon="eye" :href="route('ativos-carteira.show', $ativo)" wire:navigate :aria-label="__('Ver')" />
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('ativos-carteira.edit', $ativo)" wire:navigate :aria-label="__('Editar')" />
                                    <form method="POST" action="{{ route('ativos-carteira.destroy', $ativo) }}" onsubmit="return confirm('{{ __('Excluir este ativo?') }}')">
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
