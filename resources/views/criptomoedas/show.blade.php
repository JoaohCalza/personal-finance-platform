<x-layouts::app :title="$criptomoeda->nome">
    <div class="flex max-w-lg flex-col gap-6">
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
        </flux:card>

        <div class="flex gap-2">
            @if (auth()->user()->is_admin)
                <flux:button variant="primary" icon="pencil-square" :href="route('criptomoedas.edit', $criptomoeda)" wire:navigate>{{ __('Editar') }}</flux:button>
            @endif
            <flux:button variant="ghost" :href="route('criptomoedas.index')" wire:navigate>{{ __('Voltar') }}</flux:button>
        </div>
    </div>
</x-layouts::app>
