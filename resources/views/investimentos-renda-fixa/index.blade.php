<x-layouts::app :title="__('Renda fixa')">
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl" level="1">{{ __('Renda fixa') }}</flux:heading>
                <flux:subheading>{{ __('Seus investimentos em renda fixa.') }}</flux:subheading>
            </div>

            <flux:button variant="primary" icon="plus" :href="route('investimentos-renda-fixa.create')" wire:navigate>
                {{ __('Novo investimento') }}
            </flux:button>
        </div>

        @include('partials.flash')

        @if ($investimentos->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
                <flux:text>{{ __('Nenhum investimento cadastrado.') }}</flux:text>
            </div>
        @else
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Tipo') }}</flux:table.column>
                    <flux:table.column>{{ __('Valor aplicado') }}</flux:table.column>
                    <flux:table.column>{{ __('Taxa') }}</flux:table.column>
                    <flux:table.column>{{ __('Aplicação') }}</flux:table.column>
                    <flux:table.column>{{ __('Vencimento') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Ações') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($investimentos as $investimento)
                        <flux:table.row :key="$investimento->id">
                            <flux:table.cell variant="strong">{{ \App\Models\InvestimentoRendaFixa::TIPOS[$investimento->tipo] ?? $investimento->tipo }}</flux:table.cell>
                            <flux:table.cell>R$ {{ number_format((float) $investimento->valor_aplicado, 2, ',', '.') }}</flux:table.cell>
                            <flux:table.cell>{{ $investimento->taxa !== null ? number_format((float) $investimento->taxa, 2, ',', '.').'%' : '—' }}</flux:table.cell>
                            <flux:table.cell>{{ $investimento->data_aplicacao->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>{{ $investimento->data_vencimento?->format('d/m/Y') ?? '—' }}</flux:table.cell>
                            <flux:table.cell align="end">
                                <div class="flex justify-end gap-1">
                                    <flux:button size="sm" variant="ghost" icon="eye" :href="route('investimentos-renda-fixa.show', $investimento)" wire:navigate :aria-label="__('Ver')" />
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('investimentos-renda-fixa.edit', $investimento)" wire:navigate :aria-label="__('Editar')" />
                                    <form method="POST" action="{{ route('investimentos-renda-fixa.destroy', $investimento) }}" onsubmit="return confirm('{{ __('Excluir este investimento?') }}')">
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
