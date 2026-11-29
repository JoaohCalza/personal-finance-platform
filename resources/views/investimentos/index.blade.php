<x-layouts::app :title="__('Meus investimentos')">
    <div class="flex flex-col gap-6">
        <div>
            <flux:heading size="xl" level="1">{{ __('Meus investimentos') }}</flux:heading>
            <flux:subheading>{{ __('Posições calculadas a partir das suas operações, com cotação atual do CoinGecko.') }}</flux:subheading>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <flux:button variant="primary" icon="plus" :href="route('operacoes-cripto.create')" wire:navigate>{{ __('Registrar operação') }}</flux:button>
            <x-seletor-moeda :moeda="$cripto['moeda']" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <flux:card>
                <flux:text>{{ __('Cripto – investido') }}</flux:text>
                <flux:heading size="xl" class="mt-1"><x-moeda :valor="$cripto['valor_investido']" :moeda="$cripto['moeda']" /></flux:heading>
            </flux:card>
            <flux:card>
                <flux:text>{{ __('Cripto – valor atual') }}</flux:text>
                <flux:heading size="xl" class="mt-1"><x-moeda :valor="$cripto['valor_atual']" :moeda="$cripto['moeda']" /></flux:heading>
            </flux:card>
            <flux:card>
                <flux:text>{{ __('Cripto – resultado em aberto') }}</flux:text>
                <flux:heading size="xl" class="mt-1"><x-moeda :valor="$cripto['resultado']" :moeda="$cripto['moeda']" sinal colorido /></flux:heading>
                <x-variacao :valor="$cripto['resultado_percentual']" class="text-sm" />
            </flux:card>
            <flux:card>
                <flux:text>{{ __('Cripto – lucro realizado') }}</flux:text>
                <flux:heading size="xl" class="mt-1"><x-moeda :valor="$lucroRealizado['total']" sinal colorido /></flux:heading>
                <flux:text size="sm">{{ __('No mês:') }} <x-moeda :valor="$lucroRealizado['periodo']" sinal /></flux:text>
            </flux:card>
            <flux:card>
                <flux:text>{{ __('Renda fixa – valor atual') }}</flux:text>
                <flux:heading size="xl" class="mt-1"><x-moeda :valor="$rendaFixa['valor_atual']" /></flux:heading>
                <flux:text size="sm">{{ __('Aplicado:') }} <x-moeda :valor="$rendaFixa['valor_aplicado']" /></flux:text>
            </flux:card>
        </div>

        @if ($cripto['posicoes'] === [])
            <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
                <flux:text>{{ __('Nenhuma posição em criptomoedas. Registre uma compra em Operações.') }}</flux:text>
                <flux:text size="sm" class="mt-1">{{ __('Comprou antes de usar o sistema? Registre a compra com a data e o preço originais.') }}</flux:text>
            </div>
        @else
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Carteira') }}</flux:table.column>
                    <flux:table.column>{{ __('Criptomoeda') }}</flux:table.column>
                    <flux:table.column>{{ __('Quantidade') }}</flux:table.column>
                    <flux:table.column>{{ __('Preço médio') }}</flux:table.column>
                    <flux:table.column>{{ __('Investido') }}</flux:table.column>
                    <flux:table.column>{{ __('Cotação') }}</flux:table.column>
                    <flux:table.column>{{ __('Valor atual') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Resultado') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($cripto['posicoes'] as $posicao)
                        <flux:table.row :key="$posicao['ativo']->id">
                            <flux:table.cell>{{ $posicao['ativo']->carteira->nome }}</flux:table.cell>
                            <flux:table.cell variant="strong">
                                <a href="{{ route('criptomoedas.show', $posicao['ativo']->criptomoeda) }}" wire:navigate class="hover:underline">{{ $posicao['ativo']->criptomoeda->nome }} ({{ $posicao['ativo']->criptomoeda->simbolo }})</a>
                            </flux:table.cell>
                            <flux:table.cell>{{ rtrim(rtrim(number_format($posicao['quantidade'], 8, ',', '.'), '0'), ',') }}</flux:table.cell>
                            <flux:table.cell><x-moeda :valor="$posicao['preco_medio']" :moeda="$cripto['moeda']" /></flux:table.cell>
                            <flux:table.cell><x-moeda :valor="$posicao['valor_investido']" :moeda="$cripto['moeda']" /></flux:table.cell>
                            <flux:table.cell>
                                <x-moeda :valor="$posicao['preco_atual']" :moeda="$cripto['moeda']" />
                                <x-variacao :valor="$posicao['variacao_24h']" class="block text-xs" />
                            </flux:table.cell>
                            <flux:table.cell><x-moeda :valor="$posicao['valor_atual']" :moeda="$cripto['moeda']" /></flux:table.cell>
                            <flux:table.cell align="end">
                                <x-moeda :valor="$posicao['resultado']" :moeda="$cripto['moeda']" sinal colorido />
                                <x-variacao :valor="$posicao['resultado_percentual']" class="block text-xs" />
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </div>
</x-layouts::app>
