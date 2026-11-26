<x-layouts::app :title="$movimentacao->descricao ?? $movimentacao->categoria->nome">
    <div class="flex max-w-lg flex-col gap-6">
        <flux:heading size="xl" level="1">{{ $movimentacao->descricao ?? $movimentacao->categoria->nome }}</flux:heading>

        <flux:card class="flex flex-col gap-4">
            <div>
                <flux:text>{{ __('Tipo') }}</flux:text>
                <flux:heading>{{ ucfirst($movimentacao->tipo) }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Categoria') }}</flux:text>
                <flux:heading>{{ $movimentacao->categoria->nome }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Valor') }}</flux:text>
                <flux:heading>R$ {{ number_format((float) $movimentacao->valor, 2, ',', '.') }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Data') }}</flux:text>
                <flux:heading>{{ $movimentacao->data_movimentacao->format('d/m/Y') }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Descrição') }}</flux:text>
                <flux:heading>{{ $movimentacao->descricao ?? '—' }}</flux:heading>
            </div>
        </flux:card>

        <div class="flex gap-2">
            <flux:button variant="primary" icon="pencil-square" :href="route('movimentacoes.edit', $movimentacao)" wire:navigate>{{ __('Editar') }}</flux:button>
            <flux:button variant="ghost" :href="route('movimentacoes.index')" wire:navigate>{{ __('Voltar') }}</flux:button>
        </div>
    </div>
</x-layouts::app>
