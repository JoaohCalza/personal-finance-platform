<x-layouts::app :title="$criptomoeda->nome">
    <div class="flex max-w-3xl flex-col gap-6">
        <flux:heading size="xl" level="1">{{ $criptomoeda->nome }}</flux:heading>

        <flux:card class="flex flex-col gap-4">
            <div>
                <flux:text>{{ __('Nome') }}</flux:text>
                <flux:heading>{{ $criptomoeda->nome }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Símbolo') }}</flux:text>
                <flux:heading>{{ $criptomoeda->simbolo }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('ID na API') }}</flux:text>
                <flux:heading>{{ $criptomoeda->api_id }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Cotação atual') }}</flux:text>
                <flux:heading><x-moeda :valor="$cotacao['preco'] ?? null" /> <x-variacao :valor="$cotacao['variacao_24h'] ?? null" class="text-sm" /></flux:heading>
                @if (isset($cotacao['preco_usd']))
                    <flux:text size="sm"><x-moeda :valor="$cotacao['preco_usd']" moeda="usd" /></flux:text>
                @endif
            </div>
        </flux:card>

        <flux:card class="flex flex-col gap-4">
            <div>
                <flux:heading size="lg">{{ __('Análise de preço') }}</flux:heading>
                <flux:text size="sm">{{ __('Indicadores calculados sobre os preços diários dos últimos 90 dias. Não é recomendação de investimento.') }}</flux:text>
            </div>

            @if ($analise === null)
                <flux:text>{{ __('Histórico de preços indisponível no momento.') }}</flux:text>
            @else
                <div class="flex items-center gap-2">
                    <flux:badge :color="['alta' => 'green', 'baixa' => 'red', 'lateral' => 'zinc'][$analise['tendencia']]">{{ __('Tendência de :tendencia', ['tendencia' => $analise['tendencia']]) }}</flux:badge>
                    <flux:badge :color="['sobrecomprado' => 'amber', 'sobrevendido' => 'sky', 'neutro' => 'zinc'][$analise['sinal_rsi']]">{{ __('IFR :sinal', ['sinal' => $analise['sinal_rsi']]) }}</flux:badge>
                </div>

                <flux:text>{{ $analise['resumo'] }}</flux:text>

                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div>
                        <flux:text size="sm">{{ __('Média móvel 7d') }}</flux:text>
                        <flux:heading><x-moeda :valor="$analise['media_movel_7']" /></flux:heading>
                    </div>
                    <div>
                        <flux:text size="sm">{{ __('Média móvel 30d') }}</flux:text>
                        <flux:heading><x-moeda :valor="$analise['media_movel_30']" /></flux:heading>
                    </div>
                    <div>
                        <flux:text size="sm">{{ __('IFR (14d)') }}</flux:text>
                        <flux:heading>{{ number_format($analise['rsi_14'], 1, ',', '.') }}</flux:heading>
                    </div>
                    <div>
                        <flux:text size="sm">{{ __('Volatilidade diária (30d)') }}</flux:text>
                        <flux:heading>{{ number_format($analise['volatilidade_30'], 2, ',', '.') }}%</flux:heading>
                    </div>
                    <div>
                        <flux:text size="sm">{{ __('Variação 7d') }}</flux:text>
                        <flux:heading><x-variacao :valor="$analise['variacao_7']" /></flux:heading>
                    </div>
                    <div>
                        <flux:text size="sm">{{ __('Variação 30d') }}</flux:text>
                        <flux:heading><x-variacao :valor="$analise['variacao_30']" /></flux:heading>
                    </div>
                </div>
            @endif
        </flux:card>

        <div class="flex gap-2">
            @if (auth()->user()->is_admin)
                <flux:button variant="primary" icon="pencil-square" :href="route('criptomoedas.edit', $criptomoeda)" wire:navigate>{{ __('Editar') }}</flux:button>
            @endif
            <flux:button variant="ghost" :href="route('criptomoedas.index')" wire:navigate>{{ __('Voltar') }}</flux:button>
        </div>
    </div>
</x-layouts::app>
