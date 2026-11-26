<x-layouts::app :title="__('Alerta de :cripto', ['cripto' => $alerta->criptomoeda->nome])">
    <div class="flex max-w-lg flex-col gap-6">
        <flux:heading size="xl" level="1">{{ __('Alerta de :cripto', ['cripto' => $alerta->criptomoeda->nome]) }}</flux:heading>

        <flux:card class="flex flex-col gap-4">
            <div>
                <flux:text>{{ __('Criptomoeda') }}</flux:text>
                <flux:heading>{{ $alerta->criptomoeda->nome }} ({{ $alerta->criptomoeda->simbolo }})</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Condição') }}</flux:text>
                <flux:heading>{{ $alerta->tipo === 'acima' ? __('Acima de') : __('Abaixo de') }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Valor alvo') }}</flux:text>
                <flux:heading>R$ {{ number_format((float) $alerta->valor_alvo, 2, ',', '.') }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Status') }}</flux:text>
                <flux:heading>{{ $alerta->ativo ? __('Ativo') : __('Inativo') }}</flux:heading>
            </div>
        </flux:card>

        <div class="flex gap-2">
            <flux:button variant="primary" icon="pencil-square" :href="route('alertas.edit', $alerta)" wire:navigate>{{ __('Editar') }}</flux:button>
            <flux:button variant="ghost" :href="route('alertas.index')" wire:navigate>{{ __('Voltar') }}</flux:button>
        </div>
    </div>
</x-layouts::app>
