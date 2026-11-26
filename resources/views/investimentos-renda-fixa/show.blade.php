<x-layouts::app :title="\App\Models\InvestimentoRendaFixa::TIPOS[$investimento->tipo] ?? $investimento->tipo">
    <div class="flex max-w-lg flex-col gap-6">
        <flux:heading size="xl" level="1">{{ \App\Models\InvestimentoRendaFixa::TIPOS[$investimento->tipo] ?? $investimento->tipo }}</flux:heading>

        <flux:card class="flex flex-col gap-4">
            <div>
                <flux:text>{{ __('Tipo') }}</flux:text>
                <flux:heading>{{ \App\Models\InvestimentoRendaFixa::TIPOS[$investimento->tipo] ?? $investimento->tipo }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Valor aplicado') }}</flux:text>
                <flux:heading>R$ {{ number_format((float) $investimento->valor_aplicado, 2, ',', '.') }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Taxa') }}</flux:text>
                <flux:heading>{{ $investimento->taxa !== null ? number_format((float) $investimento->taxa, 4, ',', '.').'%' : '—' }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Data de aplicação') }}</flux:text>
                <flux:heading>{{ $investimento->data_aplicacao->format('d/m/Y') }}</flux:heading>
            </div>
            <div>
                <flux:text>{{ __('Data de vencimento') }}</flux:text>
                <flux:heading>{{ $investimento->data_vencimento?->format('d/m/Y') ?? '—' }}</flux:heading>
            </div>
        </flux:card>

        <div class="flex gap-2">
            <flux:button variant="primary" icon="pencil-square" :href="route('investimentos-renda-fixa.edit', $investimento)" wire:navigate>{{ __('Editar') }}</flux:button>
            <flux:button variant="ghost" :href="route('investimentos-renda-fixa.index')" wire:navigate>{{ __('Voltar') }}</flux:button>
        </div>
    </div>
</x-layouts::app>
