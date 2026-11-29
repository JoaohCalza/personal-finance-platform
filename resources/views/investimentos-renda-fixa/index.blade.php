<x-layouts::app :title="__('Renda fixa')">
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl" level="1">{{ __('Renda fixa') }}</flux:heading>
                <flux:subheading>{{ __('Seus investimentos em renda fixa, com valor atual estimado pelo CDI do Banco Central.') }}</flux:subheading>
            </div>

            <flux:button variant="primary" icon="plus" :href="route('investimentos-renda-fixa.create')" wire:navigate>
                {{ __('Novo investimento') }}
            </flux:button>
        </div>

        @include('partials.flash')

        @if ($rendaFixa['investimentos'] === [])
            <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
                <flux:text>{{ __('Nenhum investimento cadastrado.') }}</flux:text>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-3">
                <flux:card>
                    <flux:text>{{ __('Total aplicado') }}</flux:text>
                    <flux:heading size="xl" class="mt-1"><x-moeda :valor="$rendaFixa['valor_aplicado']" /></flux:heading>
                </flux:card>
                <flux:card>
                    <flux:text>{{ __('Valor atual (estimado)') }}</flux:text>
                    <flux:heading size="xl" class="mt-1"><x-moeda :valor="$rendaFixa['valor_atual']" /></flux:heading>
                </flux:card>
                <flux:card>
                    <flux:text>{{ __('Rendimento até hoje') }}</flux:text>
                    <flux:heading size="xl" class="mt-1"><x-moeda :valor="$rendaFixa['rendimento']" sinal colorido /></flux:heading>
                    <x-variacao :valor="$rendaFixa['rendimento_percentual']" class="text-sm" />
                </flux:card>
            </div>

            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Tipo') }}</flux:table.column>
                    <flux:table.column>{{ __('Rentabilidade') }}</flux:table.column>
                    <flux:table.column>{{ __('Valor aplicado') }}</flux:table.column>
                    <flux:table.column>{{ __('Valor atual (estimado)') }}</flux:table.column>
                    <flux:table.column>{{ __('Rendimento') }}</flux:table.column>
                    <flux:table.column>{{ __('No vencimento (projeção)') }}</flux:table.column>
                    <flux:table.column>{{ __('Período') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Ações') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($rendaFixa['investimentos'] as $item)
                        @php($investimento = $item['investimento'])
                        <flux:table.row :key="$investimento->id">
                            <flux:table.cell variant="strong">{{ \App\Models\InvestimentoRendaFixa::TIPOS[$investimento->tipo] ?? $investimento->tipo }}</flux:table.cell>
                            <flux:table.cell>{{ $investimento->rentabilidadeFormatada() }}</flux:table.cell>
                            <flux:table.cell><x-moeda :valor="(float) $investimento->valor_aplicado" /></flux:table.cell>
                            <flux:table.cell><x-moeda :valor="$item['valor_atual']" class="font-medium" /></flux:table.cell>
                            <flux:table.cell>
                                <x-moeda :valor="$item['rendimento']" sinal colorido />
                                <x-variacao :valor="$item['rendimento_percentual']" class="block text-xs" />
                            </flux:table.cell>
                            <flux:table.cell>
                                @if ($investimento->data_vencimento === null)
                                    <span class="text-zinc-400">{{ __('Sem vencimento') }}</span>
                                @else
                                    <x-moeda :valor="$item['valor_vencimento']" />
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $investimento->data_aplicacao->format('d/m/Y') }}
                                <span class="block text-xs text-zinc-500">{{ __('até :data', ['data' => $investimento->data_vencimento?->format('d/m/Y') ?? '—']) }}</span>
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <div class="flex justify-end gap-1">
                                    <flux:button size="sm" variant="ghost" icon="eye" :href="route('investimentos-renda-fixa.show', $investimento)" wire:navigate :aria-label="__('Ver')" />
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('investimentos-renda-fixa.edit', $investimento)" wire:navigate :aria-label="__('Editar')" />
                                    <form method="POST" action="{{ route('investimentos-renda-fixa.destroy', $investimento) }}" data-confirm="{{ __('Excluir este investimento?') }}">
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

            <flux:text size="sm">{{ __('Valores brutos, sem imposto de renda. A projeção dos pós-fixados supõe que o CDI atual se mantenha até o vencimento.') }}</flux:text>
        @endif
    </div>
</x-layouts::app>
