<x-layouts::app :title="__(':tipo de :cripto', ['tipo' => ucfirst($operacao->tipo), 'cripto' => $operacao->criptomoeda->nome])">
    <div class="flex max-w-lg flex-col gap-6">
        <flux:heading size="xl" level="1">{{ __(':tipo de :cripto', ['tipo' => ucfirst($operacao->tipo), 'cripto' => $operacao->criptomoeda->nome]) }}</flux:heading>

        <flux:card class="flex flex-col gap-4">
            <div>
                <flux:text>{{ __('Tipo') }}</flux:text>
                <flux:heading>{{ ucfirst($operacao->tipo) }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Carteira') }}</flux:text>
                <flux:heading>{{ $operacao->carteira->nome }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Criptomoeda') }}</flux:text>
                <flux:heading>{{ $operacao->criptomoeda->nome }} ({{ $operacao->criptomoeda->simbolo }})</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Quantidade') }}</flux:text>
                <flux:heading>{{ rtrim(rtrim(number_format((float) $operacao->quantidade, 8, ',', '.'), '0'), ',') }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Preço unitário') }}</flux:text>
                <flux:heading>R$ {{ number_format((float) $operacao->preco_unitario, 2, ',', '.') }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Taxas') }}</flux:text>
                <flux:heading>R$ {{ number_format((float) ($operacao->taxas ?? 0), 2, ',', '.') }}</flux:heading>
            </div>
            @if ($resultado !== null)
                <div>
                    <flux:text>{{ __('Resultado da venda') }}</flux:text>
                    <flux:heading>
                        <x-moeda :valor="$resultado['resultado']" sinal colorido /> <x-variacao :valor="$resultado['percentual']" class="text-sm" />
                    </flux:heading>
                    <flux:text size="sm">{{ __('Custo pelo preço médio: :custo', ['custo' => 'R$ '.number_format($resultado['custo'], 2, ',', '.')]) }}</flux:text>
                </div>
            @endif
            <div>
                <flux:text>{{ __('Data') }}</flux:text>
                <flux:heading>{{ $operacao->data_operacao->format('d/m/Y') }}</flux:heading>
            </div>
        </flux:card>

        <div class="flex gap-2">
            <flux:button variant="primary" icon="pencil-square" :href="route('operacoes-cripto.edit', $operacao)" wire:navigate>{{ __('Editar') }}</flux:button>
            <flux:button variant="ghost" :href="route('operacoes-cripto.index')" wire:navigate>{{ __('Voltar') }}</flux:button>
        </div>
    </div>
</x-layouts::app>
