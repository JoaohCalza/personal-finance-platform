<x-layouts::app :title="__('Movimentações')">
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl" level="1">{{ __('Movimentações') }}</flux:heading>
                <flux:subheading>{{ __('Registre suas receitas e despesas.') }}</flux:subheading>
            </div>

            <flux:button variant="primary" icon="plus" :href="route('movimentacoes.create')" wire:navigate>
                {{ __('Nova movimentação') }}
            </flux:button>
        </div>

        @include('partials.flash')

        @if ($movimentacoes->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
                <flux:text>{{ __('Nenhuma movimentação cadastrada.') }}</flux:text>
            </div>
        @else
            <flux:table :paginate="$movimentacoes">
                <flux:table.columns>
                    <flux:table.column>{{ __('Data') }}</flux:table.column>
                    <flux:table.column>{{ __('Descrição') }}</flux:table.column>
                    <flux:table.column>{{ __('Categoria') }}</flux:table.column>
                    <flux:table.column>{{ __('Valor') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Ações') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($movimentacoes as $movimentacao)
                        <flux:table.row :key="$movimentacao->id">
                            <flux:table.cell>{{ $movimentacao->data_movimentacao->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell variant="strong">{{ $movimentacao->descricao ?? '—' }}</flux:table.cell>
                            <flux:table.cell>{{ $movimentacao->categoria->nome }}</flux:table.cell>
                            <flux:table.cell><flux:badge size="sm" :color="$movimentacao->tipo === 'receita' ? 'green' : 'red'">R$ {{ number_format((float) $movimentacao->valor, 2, ',', '.') }}</flux:badge></flux:table.cell>
                            <flux:table.cell align="end">
                                <div class="flex justify-end gap-1">
                                    <flux:button size="sm" variant="ghost" icon="eye" :href="route('movimentacoes.show', $movimentacao)" wire:navigate :aria-label="__('Ver')" />
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('movimentacoes.edit', $movimentacao)" wire:navigate :aria-label="__('Editar')" />
                                    <form method="POST" action="{{ route('movimentacoes.destroy', $movimentacao) }}" onsubmit="return confirm('{{ __('Excluir esta movimentação?') }}')">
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
