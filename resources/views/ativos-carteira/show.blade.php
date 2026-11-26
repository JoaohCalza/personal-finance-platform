<x-layouts::app :title="$ativo->criptomoeda->nome">
    <div class="flex max-w-lg flex-col gap-6">
        <flux:heading size="xl" level="1">{{ $ativo->criptomoeda->nome }}</flux:heading>

        <flux:card class="flex flex-col gap-4">
            <div>
                <flux:text>{{ __('Carteira') }}</flux:text>
                <flux:heading>{{ $ativo->carteira->nome }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Criptomoeda') }}</flux:text>
                <flux:heading>{{ $ativo->criptomoeda->nome }} ({{ $ativo->criptomoeda->simbolo }})</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Quantidade') }}</flux:text>
                <flux:heading>{{ rtrim(rtrim(number_format((float) $ativo->quantidade, 8, ',', '.'), '0'), ',') }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Preço médio') }}</flux:text>
                <flux:heading>R$ {{ number_format((float) $ativo->preco_medio, 2, ',', '.') }}</flux:heading>
            </div>
        </flux:card>

        <div class="flex gap-2">
            <flux:button variant="primary" icon="pencil-square" :href="route('ativos-carteira.edit', $ativo)" wire:navigate>{{ __('Editar') }}</flux:button>
            <flux:button variant="ghost" :href="route('ativos-carteira.index')" wire:navigate>{{ __('Voltar') }}</flux:button>
        </div>
    </div>
</x-layouts::app>
