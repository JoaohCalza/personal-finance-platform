<x-layouts::app :title="__('Criptomoedas')">
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl" level="1">{{ __('Criptomoedas') }}</flux:heading>
                <flux:subheading>{{ __('Criptomoedas disponíveis para carteiras, operações e alertas.') }}</flux:subheading>
            </div>

            @if (auth()->user()->is_admin)
                <flux:button variant="primary" icon="plus" :href="route('criptomoedas.create')" wire:navigate>
                    {{ __('Nova criptomoeda') }}
                </flux:button>
            @endif
        </div>

        @include('partials.flash')

        @if ($criptomoedas->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
                <flux:text>{{ __('Nenhuma criptomoeda cadastrada.') }}</flux:text>
            </div>
        @else
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Nome') }}</flux:table.column>
                    <flux:table.column>{{ __('Símbolo') }}</flux:table.column>
                    <flux:table.column>{{ __('ID na API') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Ações') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($criptomoedas as $criptomoeda)
                        <flux:table.row :key="$criptomoeda->id">
                            <flux:table.cell variant="strong">{{ $criptomoeda->nome }}</flux:table.cell>
                            <flux:table.cell>{{ $criptomoeda->simbolo }}</flux:table.cell>
                            <flux:table.cell>{{ $criptomoeda->api_id }}</flux:table.cell>
                            <flux:table.cell align="end">
                                <div class="flex justify-end gap-1">
                                    <flux:button size="sm" variant="ghost" icon="eye" :href="route('criptomoedas.show', $criptomoeda)" wire:navigate :aria-label="__('Ver')" />
                                    @if (auth()->user()->is_admin)
                                        <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('criptomoedas.edit', $criptomoeda)" wire:navigate :aria-label="__('Editar')" />
                                        <form method="POST" action="{{ route('criptomoedas.destroy', $criptomoeda) }}" data-confirm="{{ __('Excluir esta criptomoeda?') }}" data-confirm-text="{{ __('Operações, posições e alertas desta criptomoeda de todos os usuários também serão excluídos.') }}">
                                            @csrf
                                            @method('DELETE')
                                            <flux:button size="sm" variant="ghost" icon="trash" type="submit" class="text-red-500!" :aria-label="__('Excluir')" />
                                        </form>
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </div>
</x-layouts::app>
